import { Footer } from "@/components/layout/Footer";
import { Header } from "@/components/layout/Header";
import { Loader } from "@/components/layout/Loader";
import { NavFooter } from "@/components/layout/NavFooter";
import NotFound from "@/components/layout/NotFound";
import { ProtectedRoute } from "@/components/layout/ProtectedRoute";
import { ScrollTopButton } from "@/components/layout/ScrollTopButton";
import { useWindowScroll } from "@/hooks/useWindowScroll";
import { CatalogPage } from "@/pages/CatalogPage";
import { LoginPage } from "@/pages/LoginPage";
import { MainPage } from "@/pages/MainPage";
import { ProductPage } from "@/pages/ProductPage";
import { ProfilePage } from "@/pages/ProfilePage";
import { RegisterPage } from "@/pages/RegisterPage";
import { VerifyEmailPage } from "@/pages/VerifyEmailPage";
import { useStore } from "@/store/root.store";
import { UserRoles } from "@/types";
import { RoutesConfig } from "@/types/pagesConfig";
import { observer } from "mobx-react-lite";
import { BrowserRouter, Route, Routes } from "react-router-dom";

const AppContent = observer(() => {
    const { userStore: { isLoading } } = useStore();
    const { showScrollTop, scrollToTop } = useWindowScroll();

    return (
        <div className="flex min-h-dvh flex-col bg-surface">
            <Header />

            <main className="flex flex-1 flex-col">
                {isLoading ? (
                    <div className="flex flex-1 items-center justify-center">
                        <Loader />
                    </div>
                ) : (
                    <Routes>
                        <Route path={RoutesConfig.HOME.path} element={<MainPage />} />
                        <Route path={RoutesConfig.LOGIN.path} element={<LoginPage />} />
                        <Route path={RoutesConfig.REGISTER.path} element={<RegisterPage />} />
                        <Route path={RoutesConfig.VERIFY_EMAIL.path} element={<VerifyEmailPage />} />
                        <Route path={RoutesConfig.CATALOG.path} element={<CatalogPage />} />
                        <Route path={RoutesConfig.PRODUCT.path} element={<ProductPage />} />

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
