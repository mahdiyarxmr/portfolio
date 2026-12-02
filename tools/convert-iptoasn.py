#!/usr/bin/env python3
"""Convert iptoasn.com PDDL country TSV .gz files into fixed-width sorted ranges.
Run on your computer, not required by the hosted site. Supply v4.gz v6.gz output-directory.
"""
import gzip, ipaddress, re, sys
from pathlib import Path
if len(sys.argv)!=4:
 raise SystemExit('Usage: python3 convert-iptoasn.py ip2country-v4.tsv.gz ip2country-v6.tsv.gz OUTPUT_DIR')
out=Path(sys.argv[3]);out.mkdir(parents=True,exist_ok=True)
for version,source in [(4,sys.argv[1]),(6,sys.argv[2])]:
 rows=[]
 with gzip.open(source,'rt',encoding='ascii') as f:
  for line in f:
   a,b,cc=line.rstrip('\n').split('\t')
   if not re.fullmatch('[A-Z]{2}',cc):continue
   low=ipaddress.ip_address(a);high=ipaddress.ip_address(b)
   if low.version!=version or high.version!=version or int(low)>int(high):raise ValueError('Invalid IP range')
   rows.append((int(low),int(high),cc))
 rows.sort()
 for prev,cur in zip(rows,rows[1:]):
  if cur[0]<=prev[1]:raise ValueError(f'Overlapping ranges {prev} / {cur}')
 size=4 if version==4 else 16; target=out/f'iptoasn-country-v{version}.bin'; tmp=target.with_suffix('.tmp')
 with tmp.open('wb') as f:
  for a,b,cc in rows:f.write(a.to_bytes(size,'big')+b.to_bytes(size,'big')+cc.encode('ascii'))
 tmp.replace(target);print(f'{target}: {len(rows)} ranges')
