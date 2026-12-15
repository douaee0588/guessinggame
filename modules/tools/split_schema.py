#!/usr/bin/env python3
"""Découpe database/services_extension.sql en modules/NN-slug/schema.sql (usage unique, conservé pour mémoire)."""
import re, os, sys
ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
SLUGS = {
 '01':'business-types','02':'team','03':'services-staff','04':'classes','05':'locations','06':'media',
 '07':'cancellation-policies','08':'dynamic-pricing','09':'payments','10':'invoices','11':'subscriptions',
 '12':'promo-codes','13':'loyalty','14':'reviews','15':'favorites','16':'waitlist','17':'recurring-group',
 '18':'access-codes','19':'messaging','20':'notifications','21':'crm','22':'marketing','23':'products',
 '24':'contracts','25':'domains','26':'calendars','27':'marketplace','28':'translations','29':'two-factor',
 '30':'referrals','31':'reports','32':'support','33':'api-webhooks','34':'ai-assistant','35':'audit-log',
 '36':'analytics'}
CORE = {'users','user_roles','businesses','business_types','resources','reservations','business_customers'}
src = open(os.path.join(ROOT,'database/services_extension.sql'), encoding='utf-8').read()
parts = re.split(r'\n(?=-- -{60,}\n-- \d\d\. )', src)
sections = []
for p in parts[1:]:
    p = re.sub(r'\n-- =+\n-- Fin du script\n-- =+\n?$', '\n', p)
    m = re.match(r'-- -+\n-- (\d\d)\. (.+)\n-- -+\n', p)
    sections.append((m.group(1), m.group(2), p[m.end():].strip('\n') + '\n'))
owner = {}
for num, _, body in sections:
    for t in re.findall(r'CREATE TABLE IF NOT EXISTS (\w+)', body):
        owner[t] = num
for num, title, body in sections:
    refs = set(re.findall(r'REFERENCES (\w+)\(', body)) | set(re.findall(r'(?:FROM|JOIN) (\w+)', body)) | set(re.findall(r'ALTER TABLE (\w+)', body))
    deps = sorted({owner[r] for r in refs if r in owner and owner[r] != num})
    core = sorted({r for r in refs if r in CORE} | set(re.findall(r'ALTER TABLE (\w+)', body)) & CORE)
    d = os.path.join(ROOT, 'modules', f'{num}-{SLUGS[num]}')
    os.makedirs(d, exist_ok=True)
    dep_txt = ', '.join(f'{x}-{SLUGS[x]}' for x in deps) or 'aucun'
    header = (f"-- =====================================================================\n"
              f"-- Module {num} — {title}\n"
              f"-- =====================================================================\n"
              f"-- Tables du cœur SYNKRA utilisées : {', '.join(core) or 'aucune'}\n"
              f"-- Modules requis avant celui-ci   : {dep_txt}\n"
              f"-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.\n"
              f"-- =====================================================================\n\n"
              f"SET NAMES utf8mb4;\nSET time_zone = '+00:00';\n\n")
    open(os.path.join(d, 'schema.sql'), 'w', encoding='utf-8').write(header + body)
    print(num, SLUGS[num], 'deps:', dep_txt)
