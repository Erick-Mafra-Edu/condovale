"""Summarise a ZAP traditional-json report as Markdown; Python 3.10+.

    python security-tests/zap/summarize.py report.json [api.log]

The optional Laravel log counts the server errors the attacks caused: ZAP
does not raise an alert for a bare HTTP 500 when debug output is off, so the
log is the only place they show up.
"""
import json
import sys
from pathlib import Path

RISKS = {'3': 'Alto', '2': 'Médio', '1': 'Baixo', '0': 'Informativo'}


def main(report_path: str, log_path: str | None = None) -> int:
    report = json.loads(Path(report_path).read_text(encoding='utf-8'))
    alerts = [alert for site in report.get('site', []) for alert in site.get('alerts', [])]
    counts = {label: 0 for label in RISKS.values()}
    for alert in alerts:
        counts[RISKS.get(str(alert.get('riskcode')), 'Informativo')] += 1

    lines = [
        '## Varredura OWASP ZAP',
        '',
        f"- ZAP {report.get('@version', '?')}, gerado em {report.get('@generated', '?')}",
        '- Alvo: API descartável (Apache + MySQL) do ambiente de desenvolvimento',
        '- Alertas por risco: ' + ', '.join(f'{label} {count}' for label, count in counts.items()),
    ]
    if log_path and Path(log_path).exists():
        errors = sum(1 for line in Path(log_path).read_text(encoding='utf-8', errors='replace').splitlines() if '.ERROR:' in line)
        lines.append(f'- Erros registrados no log da aplicação durante a varredura: {errors}')
    lines += ['', '| Risco | Alerta | Ocorrências | CWE | Exemplo |', '| --- | --- | ---: | ---: | --- |']
    for alert in sorted(alerts, key=lambda a: -int(a.get('riskcode', 0))):
        instance = (alert.get('instances') or [{}])[0]
        example = f"{instance.get('method', '')} {instance.get('uri', '')}".strip()
        lines.append(f"| {RISKS.get(str(alert.get('riskcode')), '?')} | {alert.get('name') or alert.get('alert')} | {alert.get('count', len(alert.get('instances', [])))} | {alert.get('cweid', '')} | `{example}` |")
    print('\n'.join(lines))
    return 0


if __name__ == '__main__':
    raise SystemExit(main(*sys.argv[1:3]))
