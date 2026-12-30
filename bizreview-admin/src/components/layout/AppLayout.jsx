import { Outlet } from "react-router-dom";

import AppHeader from "./AppHeader";

export default function AppLayout() {
  return (
    <div className="flex min-w-0 flex-1 flex-col bg-muted/40 dark:bg-background">
      <AppHeader />
      {/* `clip`, not `hidden`: hidden would create a scroll container and
          sticky elements inside would no longer stick. */}
      <main className="flex-1 overflow-x-clip">
        <Outlet />
      </main>
    </div>
  );
}
