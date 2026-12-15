declare const CMU_REPORT_LOGO: string

const escapeHtml = (value: string) => value.replace(/[&<>]/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' })[char]!)

export const printReportHeaderStyles = `
  .report-header { text-align: center; margin-bottom: 8pt; break-after: avoid; break-inside: avoid; }
  .report-header__identity { display: flex; align-items: center; gap: 6pt; text-align: left; font: 400 12pt/1.2 Arial, sans-serif; margin-bottom: 1.5px; }
  .report-header__logo { display: block; flex: none; width: 28mm; height: auto; }
  /* Scale a 1px border so Chromium does not round the half-pixel rule up. */
  .report-header > hr { border: 0; border-top: 1px solid #777; transform: scaleY(0.5); transform-origin: top; margin: 0 0 6pt; }
  .report-header p { margin: 0 0 3pt; }
  .report-header h1 { font-size: 13pt; margin: 0 0 8pt; }
  .report-header__context { text-align: left; overflow-wrap: anywhere; }
`

export function printReportHeader(title: 'CREDIT MONITORING' | 'DAILY READING' | 'CASHIER REPORT', station: string, period: string): string {
  return `<header class="report-header">
    <div class="report-header__identity">
      <img class="report-header__logo" src="${CMU_REPORT_LOGO}" alt="">
      <div>
        <div>Republic of the Philippines</div>
        <div><strong>CENTRAL MINDANAO UNIVERSITY</strong></div>
        <div>Musuan, Maramag, Bukidnon</div>
      </div>
    </div>
    <hr>
    <p>TIN: 621-400-00</p>
    <h1>${title}</h1>
    <div class="report-header__context"><p>Station: ${escapeHtml(station)}</p><p>Business Period: ${escapeHtml(period)}</p></div>
  </header>`
}
