const manilaDate = new Intl.DateTimeFormat('en-US', {
  timeZone: 'Asia/Manila', month: 'long', day: 'numeric', year: 'numeric'
})
const manilaTime = new Intl.DateTimeFormat('en-US', {
  timeZone: 'Asia/Manila', hour: 'numeric', minute: '2-digit', hour12: true
})

export const printReportEndStyles = `
  .report-end { margin-top: 12pt; text-align: center; break-before: avoid; break-inside: avoid; }
  .report-end hr { border: 0; border-top: 1pt dashed #000; margin: 0 0 4pt; }
`

export const printReportEnd = '<div class="report-end"><hr><em>Nothing Follows</em></div>'

export function printFooter(now: Date, paper: 'report' | 'a4-landscape' | 'receipt' = 'report'): string {
  const receipt = paper === 'receipt'
  const date = manilaDate.format(now)
  const time = manilaTime.format(now)
  const stamp = receipt ? `Date and Time Printed:\\A ${date}\\A ${time}` : `Date and Time Printed: ${date} – ${time}`
  const page = paper === 'a4-landscape' ? 'size: A4 landscape; margin: 12mm 10mm 16mm;'
    : receipt ? 'margin: 0 0 14mm;' : 'margin: 10mm 10mm 14mm;'
  return `@page {
    ${page}
    @bottom-left { content: "${stamp}"; white-space: pre-wrap; font: italic 400 8pt "Courier New", monospace; color: #000; }
    @bottom-right { content: "Page " counter(page) " of " counter(pages); font: 400 8pt "Courier New", monospace; color: #000; }
  }`
}
