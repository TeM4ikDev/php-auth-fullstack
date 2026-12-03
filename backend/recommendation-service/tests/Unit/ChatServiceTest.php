<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Dto\Chat\ChatFiltersDto;
use App\Dto\Chat\ChatLimitsDto;
use App\Dto\Chat\ChatRequestDto;
use App\Dto\Llm\LlmRequestDto;
use App\Dto\Product\ProductCardResponseDto;
use App\Dto\Product\ProductSearchDto;
use App\Dto\Product\ScoredProductResponseDto;
use App\Dto\Price\PricePointDto;
use App\Exceptions\LlmUnavailableException;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\CatalogRepositoryInterface;
use App\Repositories\Interfaces\ConversationRepositoryInterface;
use App\Repositories\Interfaces\ProductDocumentRepositoryInterface;
use App\Services\Chat\AnswerComposer;
use App\Services\Chat\ChatService;
use App\Services\Chat\QueryInterpreter;
use App\Services\Conversation\ConversationService;
use App\Services\Embedding\EmbeddingClientInterface;
use App\Services\Llm\LlmClientInterface;
use App\Services\Price\PriceHistoryClientInterface;
use App\Services\Price\PriceTrendAnalyzer;
use App\Services\Price\PriceTrendService;
use DateTimeImmutable;
use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class ChatServiceTest extends TestCase
{
    private MockInterface $llm;

    private MockInterface $products;

    protected function setUp(): void
    {
        parent::setUp();

        $this->llm = Mockery::mock(LlmClientInterface::class);
        $this->products = Mockery::mock(ProductDocumentRepositoryInterface::class);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    #[Test]
    public function the_budget_is_applied_and_invented_or_irrelevant_products_never_reach_the_answer(): void
    {
        $this->llm->shouldReceive('completeJson')->twice()->andReturn(
            ['isProductRequest' => true, 'searchQuery' => 'pink sofa', 'maxPrice' => 500],
            ['productIds' => [999, 1, 2], 'answer' => 'This sofa fits.', 'suggestions' => [5, ' ', ' Show it in blue ', str_repeat('a', 61), 'Cheaper ones?', 'A third one']],
        );
        $this->products->shouldReceive('search')->once()
            ->withArgs(static fn (ProductSearchDto $search): bool => $search->filters->maxPriceMinor === 50000 && $search->storeId === 1)
            ->andReturn([$this->candidate(1, 0.91), $this->candidate(2, 0.5)]);

        $response = $this->service()->execute($this->request());

        self::assertSame('This sofa fits.', $response->answer);
        self::assertSame(['Show it in blue', 'Cheaper ones?'], $response->suggestions);
        self::assertSame([1], array_column($response->products, 'id'));
        self::assertSame(50000, $response->filters->maxPriceMinor);
        self::assertFalse($response->degraded);
    }

    #[Test]
    public function without_the_language_model_the_found_products_are_still_returned(): void
    {
        $this->llm->shouldReceive('completeJson')->andThrow(new LlmUnavailableException('down'));
        $this->products->shouldReceive('search')->andReturn([$this->candidate(1, 0.9)]);

        $response = $this->service()->execute($this->request());

        self::assertSame(AnswerComposer::FOUND_WITHOUT_EXPLANATION, $response->answer);
        self::assertSame([1], array_column($response->products, 'id'));
        self::assertTrue($response->degraded);
        self::assertSame([], $response->suggestions);
    }

    #[Test]
    public function small_talk_does_not_search_the_catalog(): void
    {
        $this->llm->shouldReceive('completeJson')->once()->andReturn(
            ['isProductRequest' => false, 'searchQuery' => '', 'reply' => 'I help to find products.'],
        );
        $this->products->shouldNotReceive('search');

        $response = $this->service()->execute($this->request());

        self::assertSame('I help to find products.', $response->answer);
        self::assertSame([], $response->products);
    }

    #[Test]
    public function a_question_about_prices_gets_figures_computed_from_the_history(): void
    {
        $this->llm->shouldReceive('completeJson')->twice()->andReturn(
            ['isProductRequest' => true, 'searchQuery' => 'sofa', 'wantsPriceHistory' => true, 'periodDays' => 365],
            ['productIds' => [1], 'answer' => 'It got cheaper.'],
        );
        $this->products->shouldReceive('search')->andReturn([$this->candidate(1, 0.9)]);

        $response = $this->service()->execute($this->request());
        $trend = $response->products[0]->priceTrend;

        self::assertNotNull($trend);
        self::assertSame(365, $trend->days);
        self::assertSame(50000, $trend->startPriceMinor);
        self::assertSame(40000, $trend->currentPriceMinor);
        self::assertSame(-20.0, $trend->changePercent);
        self::assertSame(2, $trend->changes);
        self::assertSame('2026-11-01', $trend->lastChangedAt);
    }

    private function service(): ChatService
    {
        $history = Mockery::mock(PriceHistoryClientInterface::class);
        $history->shouldReceive('points')->andReturn([
            new PricePointDto(50000, new DateTimeImmutable('2026-01-01')),
            new PricePointDto(60000, new DateTimeImmutable('2026-06-01')),
            new PricePointDto(40000, new DateTimeImmutable('2026-11-01')),
        ]);
        $limits = new ChatLimitsDto(8, 30, 24, 12, 0.8);
        $conversations = Mockery::mock(ConversationRepositoryInterface::class)->shouldIgnoreMissing();
        $conversations->shouldReceive('messages')->andReturn([]);
        $catalog = Mockery::mock(CatalogRepositoryInterface::class);
        $catalog->shouldReceive('isStoreActive')->andReturnTrue();
        $embeddings = Mockery::mock(EmbeddingClientInterface::class);
        $embeddings->shouldReceive('embedQuery')->andReturn([0.1]);
        $transactions = Mockery::mock(TransactionManagerInterface::class);
        $transactions->shouldReceive('transaction')->andReturnUsing(static fn (callable $callback): mixed => $callback());

        return new ChatService(
            new ConversationService($conversations, $catalog, $limits),
            $conversations,
            new QueryInterpreter($this->llm, new NullLogger, 'interpreter prompt'),
            new AnswerComposer($this->llm, new NullLogger, 'composer prompt'),
            $embeddings,
            $this->products,
            new PriceTrendService($history, new PriceTrendAnalyzer),
            $transactions,
            $limits,
        );
    }

    private function request(): ChatRequestDto
    {
        return new ChatRequestDto(7, 'a pink sofa under 500', null, 1, new ChatFiltersDto(null, null, true), 4);
    }

    private function candidate(int $id, float $score): ScoredProductResponseDto
    {
        return new ScoredProductResponseDto(
            new ProductCardResponseDto($id, "Product {$id}", "product-{$id}", "/catalog/product-{$id}", 40000, 'USD', null, true),
            "Product {$id}",
            $score,
        );
    }
}
