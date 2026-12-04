import { InputHTMLAttributes, forwardRef } from 'react'
import './input.css'

export type InputProps = InputHTMLAttributes<HTMLInputElement> & {
  error?: boolean
  shakeOnError?: boolean
}

export const Input = forwardRef<HTMLInputElement, InputProps>(
  function Input({ className = '', error = false, shakeOnError = false, ...rest }, ref) {
    const classes = ['ui-input', error ? 'ui-input--error' : '', error && shakeOnError ? 'ui-input--shake' : '', className]
      .filter(Boolean)
      .join(' ')

    return <input ref={ref} className={classes} aria-invalid={error || undefined} {...rest} />
  }
)
