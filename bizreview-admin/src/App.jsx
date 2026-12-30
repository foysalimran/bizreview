import { HashRouter, Navigate, Route, Routes, useLocation } from "react-router-dom";

import { ThemeProvider } from "@/components/theme-provider";
import { Toaster } from "@/components/ui/toaster";
import Layout from "./components/Layout";
import AppLayout from "./components/layout/AppLayout";
import AdminMenuScrollFix from "./components/layout/AdminMenuScrollFix";
import { ROUTES, fallbackFor } from "./routes";

/** Unknown paths: old tab links go to their new screen, others to the start. */
function Fallback() {
  const { pathname } = useLocation();
  return <Navigate to={fallbackFor(pathname)} replace />;
}

export default function App() {
  return (
    <HashRouter>
      <ThemeProvider defaultTheme="light" storageKey="bizreview-theme">
        <AdminMenuScrollFix />
        <Routes>
          <Route
            element={
              <Layout>
                <AppLayout />
              </Layout>
            }
          >
            {ROUTES.map((route) => (
              <Route key={route.path} path={route.path} element={<route.Component />} />
            ))}
            <Route path="*" element={<Fallback />} />
          </Route>
        </Routes>
        <Toaster />
      </ThemeProvider>
    </HashRouter>
  );
}
