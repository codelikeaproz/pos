import mascot from '../../assets/Application Error.webp'
import { Button } from '../ui/Button'
import './application-error.css'

export function ApplicationError() {
  return <main className="application-error" aria-labelledby="application-error-title">
    <section className="application-error__content">
      <h1 id="application-error-title">Application Error</h1>
      <img className="application-error__mascot" src={mascot} alt="" />
      <p>Something went wrong while loading the application.</p>
      <p>Please reload the page to continue. If you were recording a transaction, check its history before trying again.</p>
      <Button onClick={() => window.location.reload()}>Reload Page</Button>
    </section>
  </main>
}
