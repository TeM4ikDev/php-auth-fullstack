import { Authenticated, CanAccess, Refine, useCan } from "@refinedev/core";
import { DevtoolsPanel, DevtoolsProvider } from "@refinedev/devtools";
import { RefineKbar, RefineKbarProvider } from "@refinedev/kbar";

import {
  AppstoreOutlined,
  BarChartOutlined,
  BellOutlined,
  ShopOutlined,
  ShoppingCartOutlined,
  ShoppingOutlined,
  TagsOutlined,
  TeamOutlined,
} from "@ant-design/icons";
import { ErrorComponent, ThemedLayout, ThemedSider, ThemedTitle, useNotificationProvider } from "@refinedev/antd";
import "@refinedev/antd/dist/reset.css";

import routerProvider, {
  CatchAllNavigate,
  DocumentTitleHandler,
  NavigateToResource,
  UnsavedChangesNotifier,
} from "@refinedev/react-router";
import { App as AntdApp } from "antd";
import { BrowserRouter, Outlet, Route, Routes } from "react-router";
import { Header } from "./components/header";
import { Logo, PROJECT_NAME } from "./components/logo";
import { ColorModeContextProvider } from "./contexts/color-mode";
import { StoreScopeProvider } from "./contexts/store-scope";
import { AnalyticsDashboard } from "./pages/analytics";
import { AttributeCreate, AttributeEdit, AttributeList } from "./pages/attributes";
import { CategoryList } from "./pages/categories";
import { Login } from "./pages/login";
import { NotificationList } from "./pages/notifications";
import { OrderList } from "./pages/orders";
import { ProductCreate, ProductEdit, ProductList } from "./pages/products";
import { StoreCreate, StoreEdit, StoreList } from "./pages/stores";
import { UserEdit, UserList } from "./pages/users";
import { accessControlProvider } from "./providers/accessControl";
import { authProvider } from "./providers/auth";
import { catalogDataProvider } from "./providers/catalog";
import { dataProvider, notificationsDataProvider } from "./providers/data";
import { ordersDataProvider } from "./providers/orders";

const IndexRedirect = () => {
  const { data, isLoading } = useCan({ resource: "users", action: "list" });

  if (isLoading) {
    return null;
  }

  return <NavigateToResource resource={data?.can ? "users" : "analytics"} />;
};

function App() {
  return (
    <BrowserRouter>
      <RefineKbarProvider>
        <ColorModeContextProvider>
          <AntdApp>
            <DevtoolsProvider>
              <Refine
                dataProvider={{
                  default: dataProvider,
                  notifications: notificationsDataProvider,
                  catalog: catalogDataProvider,
                  orders: ordersDataProvider,
                }}
                notificationProvider={useNotificationProvider}
                routerProvider={routerProvider}
                authProvider={authProvider}
                accessControlProvider={accessControlProvider}
                resources={[
                  {
                    name: "users",
                    list: "/users",
                    edit: "/users/edit/:id",
                    meta: {
                      canDelete: false,
                      icon: <TeamOutlined />,
                    },
                  },
                  {
                    name: "orders",
                    list: "/orders",
                    meta: {
                      dataProviderName: "orders",
                      icon: <ShoppingCartOutlined />,
                    },
                  },
                  {
                    name: "notifications",
                    list: "/notifications",
                    meta: {
                      dataProviderName: "notifications",
                      icon: <BellOutlined />,
                    },
                  },
                  {
                    name: "analytics",
                    list: "/analytics",
                    meta: {
                      icon: <BarChartOutlined />,
                    },
                  },
                  {
                    name: "stores",
                    list: "/stores",
                    create: "/stores/create",
                    edit: "/stores/edit/:id",
                    meta: {
                      dataProviderName: "catalog",
                      icon: <ShopOutlined />,
                    },
                  },
                  {
                    name: "categories",
                    list: "/categories",
                    meta: {
                      dataProviderName: "catalog",
                      icon: <AppstoreOutlined />,
                    },
                  },
                  {
                    name: "attributes",
                    list: "/attributes",
                    create: "/attributes/create",
                    edit: "/attributes/edit/:id",
                    meta: {
                      dataProviderName: "catalog",
                      icon: <TagsOutlined />,
                    },
                  },
                  {
                    name: "products",
                    list: "/products",
                    create: "/products/create",
                    edit: "/products/edit/:id",
                    meta: {
                      dataProviderName: "catalog",
                      icon: <ShoppingOutlined />,
                    },
                  },
                ]}
                options={{
                  syncWithLocation: true,
                  warnWhenUnsavedChanges: true,
                  reactQuery: {
                    clientConfig: {
                      defaultOptions: {
                        queries: {
                          staleTime: 60_000,
                        },
                      },
                    },
                  },
                }}
              >
                <Routes>
                  <Route
                    element={
                      <Authenticated key="authenticated-inner" fallback={<CatchAllNavigate to="/login" />}>
                        <StoreScopeProvider>
                          <ThemedLayout
                            Header={Header}
                            Title={({ collapsed }) => (
                              <ThemedTitle collapsed={collapsed} text={PROJECT_NAME} icon={<Logo />} />
                            )}
                            Sider={(props) => <ThemedSider {...props} fixed />}
                          >
                            <Outlet />
                          </ThemedLayout>
                        </StoreScopeProvider>
                      </Authenticated>
                    }
                  >
                    <Route index element={<IndexRedirect />} />
                    <Route
                      path="/users"
                      element={
                        <CanAccess resource="users" action="list" fallback={<ErrorComponent />}>
                          <Outlet />
                        </CanAccess>
                      }
                    >
                      <Route index element={<UserList />} />
                      <Route path="edit/:id" element={<UserEdit />} />
                    </Route>
                    <Route
                      path="/analytics"
                      element={
                        <CanAccess resource="analytics" action="list" fallback={<ErrorComponent />}>
                          <Outlet />
                        </CanAccess>
                      }
                    >
                      <Route index element={<AnalyticsDashboard />} />
                    </Route>
                    <Route
                      path="/orders"
                      element={
                        <CanAccess resource="orders" action="list" fallback={<ErrorComponent />}>
                          <Outlet />
                        </CanAccess>
                      }
                    >
                      <Route index element={<OrderList />} />
                    </Route>
                    <Route path="/notifications">
                      <Route index element={<NotificationList />} />
                    </Route>
                    <Route
                      path="/stores"
                      element={
                        <CanAccess resource="stores" action="list" fallback={<ErrorComponent />}>
                          <Outlet />
                        </CanAccess>
                      }
                    >
                      <Route index element={<StoreList />} />
                      <Route path="create" element={<StoreCreate />} />
                      <Route path="edit/:id" element={<StoreEdit />} />
                    </Route>
                    <Route
                      path="/categories"
                      element={
                        <CanAccess resource="categories" action="list" fallback={<ErrorComponent />}>
                          <Outlet />
                        </CanAccess>
                      }
                    >
                      <Route index element={<CategoryList />} />
                    </Route>
                    <Route
                      path="/attributes"
                      element={
                        <CanAccess resource="attributes" action="list" fallback={<ErrorComponent />}>
                          <Outlet />
                        </CanAccess>
                      }
                    >
                      <Route index element={<AttributeList />} />
                      <Route path="create" element={<AttributeCreate />} />
                      <Route path="edit/:id" element={<AttributeEdit />} />
                    </Route>
                    <Route
                      path="/products"
                      element={
                        <CanAccess resource="products" action="list" fallback={<ErrorComponent />}>
                          <Outlet />
                        </CanAccess>
                      }
                    >
                      <Route index element={<ProductList />} />
                      <Route path="create" element={<ProductCreate />} />
                      <Route path="edit/:id" element={<ProductEdit />} />
                    </Route>
                    <Route path="*" element={<ErrorComponent />} />
                  </Route>
                  <Route
                    element={
                      <Authenticated key="authenticated-outer" fallback={<Outlet />}>
                        <NavigateToResource />
                      </Authenticated>
                    }
                  >
                    <Route path="/login" element={<Login />} />
                  </Route>
                </Routes>

                <RefineKbar />
                <UnsavedChangesNotifier />
                <DocumentTitleHandler
                  handler={({ autoGeneratedTitle }) => autoGeneratedTitle.replace(/Refine$/, PROJECT_NAME)}
                />
              </Refine>
              <DevtoolsPanel />
            </DevtoolsProvider>
          </AntdApp>
        </ColorModeContextProvider>
      </RefineKbarProvider>
    </BrowserRouter>
  );
}

export default App;
