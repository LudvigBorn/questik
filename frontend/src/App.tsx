import { BrowserRouter, Routes, Route, Navigate } from 'react-router-dom'
import { useAuthStore } from './store/authStore'
import AuthPage from './pages/AuthPage'
import OnboardingPage from './pages/OnboardingPage'
import DashboardPage from './pages/DashboardPage'
import QuestsPage from './pages/QuestsPage'
import VowsPage from './pages/VowsPage'
import CirclePage from './pages/CirclePage'
import Layout from './components/Layout'

function RequireAuth({ children }: { children: React.ReactNode }) {
  const { token } = useAuthStore()
  return token ? <>{children}</> : <Navigate to="/login" replace />
}

function RequireOnboarding({ children }: { children: React.ReactNode }) {
  const { isOnboarded } = useAuthStore()
  return isOnboarded ? <>{children}</> : <Navigate to="/onboarding" replace />
}

export default function App() {
  return (
    <BrowserRouter>
      <Routes>
        <Route path="/login" element={<AuthPage />} />

        <Route path="/onboarding" element={
          <RequireAuth>
            <OnboardingPage />
          </RequireAuth>
        } />

        <Route element={
          <RequireAuth>
            <RequireOnboarding>
              <Layout />
            </RequireOnboarding>
          </RequireAuth>
        }>
          <Route path="/"        element={<DashboardPage />} />
          <Route path="/quests"  element={<QuestsPage />} />
          <Route path="/vows"    element={<VowsPage />} />
          <Route path="/circle"  element={<CirclePage />} />
        </Route>

        <Route path="*" element={<Navigate to="/" replace />} />
      </Routes>
    </BrowserRouter>
  )
}
