import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import App from './App'
import { DesktopTitleBar } from './components/layout/DesktopTitleBar'
import './styles/global.css'

createRoot(document.getElementById('root')!).render(
  <StrictMode>
    <DesktopTitleBar />
    <App />
  </StrictMode>
)
