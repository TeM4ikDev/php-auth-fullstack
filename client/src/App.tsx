import { AssistantButton } from "@/components/assistant/AssistantButton";
import { Footer } from "@/components/layout/Footer";
import { BackgroundCanvas } from "@/components/layout/BackgroundCanvas";
import { Header } from "@/components/layout/Header";
import { Loader } from "@/components/layout/Loader";
import { NavFooter } from "@/components/layout/NavFooter";
import NotFound from "@/components/layout/NotFound";
import { ProtectedRoute } from "@/components/layout/ProtectedRoute";
import { ScrollTopButton } from "@/components/layout/ScrollTopButton";
import { CartPage } from "@/pages/CartPage";
import { FavoritesPage } from "@/pages/FavoritesPage";
import { useWindowScroll } from "@/hooks/useWindowScroll";
import { AssistantPage } from "@/pages/AssistantPage";
import { CatalogPage } from "@/pages/CatalogPage";
import { LoginPage } from "@/pages/LoginPage";
import { MainPage } from "@/pages/MainPage";
import { OrderPage } from "@/pages/OrderPage";
import { OrderPayPage } from "@/pages/OrderPayPage";
import { OrdersPage } from "@/pages/OrdersPage";
import { ProductPage } from "@/pages/ProductPage";
import { ProfilePage } from "@/pages/ProfilePage";
import { RegisterPage } from "@/pages/RegisterPage";
import { VerifyEmailPage } from "@/pages/VerifyEmailPage";
import { useLoaderHold } from "@/hooks/useLoaderHold";
import { useStore } from "@/store/root.store";
import { UserRoles } from "@/types";
import { RoutesConfig } from "@/types/pagesConfig";
import { observer } from "mobx-react-lite";
import { BrowserRouter, Route, Routes } from "react-router-dom";

const AppContent = observer(() => {
    const { userStore } = useStore();
    const isLoading = useLoaderHold(userStore.isLoading);
    const { showScrollTop, scrollToTop } = useWindowScroll();

    return (
        <div className="relative isolate flex min-h-dvh flex-col bg-surface">
            <div aria-hidden className="pointer-events-none fixed inset-0 -z-10">
                <BackgroundCanvas areaPerDot={110000} minDots={6} maxDots={16} />
            </div>
            <Header />

            <main className="flex min-h-[calc(100dvh-4rem)] flex-1 shrink-0 flex-col">
                {isLoading ? (
                    <div className="flex flex-1 items-center justify-center">
                        <Loader size="lg" fullScreen />
                    </div>
                ) : (
                    <Routes>
                        <Route path={RoutesConfig.HOME.path} element={<MainPage />} />
                        <Route path={RoutesConfig.LOGIN.path} element={<LoginPage />} />
                        <Route path={RoutesConfig.REGISTER.path} element={<RegisterPage />} />
                        <Route path={RoutesConfig.VERIFY_EMAIL.path} element={<VerifyEmailPage />} />
                        <Route path={RoutesConfig.CATALOG.path} element={<CatalogPage />} />
                        <Route path={RoutesConfig.PRODUCT.path} element={<ProductPage />} />
                        <Route path={RoutesConfig.CART.path} element={<CartPage />} />
                        <Route path={RoutesConfig.FAVORITES.path} element={<FavoritesPage />} />

                        {[
                            { path: RoutesConfig.ORDERS.path, page: <OrdersPage /> },
                            { path: RoutesConfig.ORDER.path, page: <OrderPage /> },
                            { path: RoutesConfig.ORDER_PAY.path, page: <OrderPayPage /> },
                            { path: RoutesConfig.ASSISTANT.path, page: <AssistantPage /> },
                        ].map(({ path, page }) => (
                            <Route
                                key={path}
                                path={path}
                                element={
                                    <ProtectedRoute allowedRoles={[UserRoles.Customer, UserRoles.Analyst, UserRoles.Admin]}>
                                        {page}
                                    </ProtectedRoute>
                                }
                            />
                        ))}

                        <Route
                            path={RoutesConfig.PROFILE.path}
                            element={
                                <ProtectedRoute
                                    allowedRoles={[UserRoles.Customer, UserRoles.Analyst, UserRoles.Admin]}
                                >
                                    <ProfilePage />
                                </ProtectedRoute>
                            }
                        />

                        <Route path="*" element={<NotFound />} />
                    </Routes>
                )}
            </main>

            <Footer />
            <NavFooter />
            <AssistantButton />
            <ScrollTopButton visible={showScrollTop} onClick={scrollToTop} />
        </div>
    );
});

function App() {
    return (
        <BrowserRouter>
            <AppContent />
        </BrowserRouter>
    );
}

export default App;
