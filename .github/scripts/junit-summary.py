#!/usr/bin/env python3
"""Résume des rapports JUnit XML (Surefire, Mocha xunit, PHPUnit) en tableau Markdown pour le résumé du job GitHub Actions.

Usage : junit-summary.py "<titre>" <fichier.xml> [<fichier.xml> ...]
Le tableau est écrit sur la sortie standard ; le workflow le redirige vers $GITHUB_STEP_SUMMARY.
"""
import sys
import xml.etree.ElementTree as ET


def suite_totals(path):
    """Renvoie (tests, échecs, erreurs, ignorés, durée) d'un fichier JUnit, qu'il ait <testsuites> ou <testsuite> pour racine."""
    root = ET.parse(path).getroot()
    # PHPUnit et Surefire imbriquent les suites : on ne compte que la ou les suites de premier niveau
    suites = [root] if root.tag == "testsuite" else list(root.findall("testsuite"))
    totals = [0, 0, 0, 0, 0.0]
    for suite in suites:
        totals[0] += int(suite.get("tests", 0))
        totals[1] += int(suite.get("failures", 0))
        totals[2] += int(suite.get("errors", 0))
        totals[3] += int(suite.get("skipped", 0))
        totals[4] += float(suite.get("time", 0) or 0)
    return totals


def main():
    title, files = sys.argv[1], sys.argv[2:]
    grand = [0, 0, 0, 0, 0.0]
    for path in files:
        for i, value in enumerate(suite_totals(path)):
            grand[i] += value
    tests, failures, errors, skipped, duration = grand
    status = "✅ succès" if failures == 0 and errors == 0 and tests > 0 else "❌ échec"

    # Tableau Markdown rendu par GitHub dans l'onglet « Summary » du run
    print(f"### {title}\n")
    print("| Tests | Échecs | Erreurs | Ignorés | Durée | Statut |")
    print("|---:|---:|---:|---:|---:|:---|")
    print(f"| {tests} | {failures} | {errors} | {skipped} | {duration:.2f} s | {status} |")
    print(f"\nRapports analysés : {len(files)} fichier(s) JUnit XML.")


if __name__ == "__main__":
    main()
