"""Summarise a ZAP traditional-json report as Markdown; Python 3.10+.

    python security-tests/zap/summarize.py report.json [api.log]

The optional container log counts the server errors the attacks caused: ZAP
does not raise an alert for a bare HTTP 500 when debug output is off, and the
two found on 2026-11-29 (DEF-13 and DEF-14) showed up only in the Apache
access log.
"""
import json
import re
import sys
from pathlib import Path

RISKS = {'3': 'Alto', '2': 'Médio', '1': 'Baixo', '0': 'Informativo'}
ACCESS_500 = re.compile(r'" 500 ')


def inside_workdir(argument: str) -> Path:
    """Resolve a path given on the command line, refusing anything outside the working directory."""
    base = Path.cwd().resolve()
    path = (base / argument).resolve()
    if not path.is_relative_to(base):
        raise SystemExit(f'Caminho fora do diretório de trabalho: {argument}')
    return path


def main(report_arg: str, log_arg: str | None = None) -> int:
    report = json.loads(inside_workdir(report_arg).read_text(encoding='utf-8'))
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
    log = inside_workdir(log_arg) if log_arg else None
    if log and log.exists():
        text = log.read_text(encoding='utf-8', errors='replace').splitlines()
        lines.append(f'- Respostas HTTP 500 no log de acesso: {sum(1 for line in text if ACCESS_500.search(line))}')
        lines.append(f"- Erros registrados pela aplicação: {sum(1 for line in text if '.ERROR:' in line)}")
    lines += ['', '| Risco | Alerta | Ocorrências | CWE | Exemplo |', '| --- | --- | ---: | ---: | --- |']
    for alert in sorted(alerts, key=lambda a: -int(a.get('riskcode', 0))):
        instance = (alert.get('instances') or [{}])[0]
        example = f"{instance.get('method', '')} {instance.get('uri', '')}".strip()
        lines.append(f"| {RISKS.get(str(alert.get('riskcode')), '?')} | {alert.get('name') or alert.get('alert')} | {alert.get('count', len(alert.get('instances', [])))} | {alert.get('cweid', '')} | `{example}` |")
    print('\n'.join(lines))
    return 0


if __name__ == '__main__':
    raise SystemExit(main(*sys.argv[1:3]))
