#!/usr/bin/env bash
set -eu
python - <<'PY'
from reportlab.pdfgen.canvas import Canvas
c=Canvas('samples/application.pdf',pagesize=(420,550))
c.setFillColorRGB(.08,.3,.26)
c.rect(0,390,420,160,fill=1,stroke=0)
c.setFillColorRGB(1,1,1)
c.setFont('Helvetica-Bold',12)
c.drawString(32,490,'LINDEN   /   SAMPLE DOCUMENT')
c.setFont('Times-Roman',34)
c.drawString(32,430,'Alex Example')
c.setFillColorRGB(.08,.3,.26)
c.setFont('Helvetica',14)
c.drawString(32,330,'Programme   /   Computing')
c.drawString(32,270,'I want to build accessible tools.')
c.drawString(32,60,'Synthetic data for trial use only')
c.save()
PY
ffmpeg -loglevel error -y -f lavfi -i color=c=0x154d43:s=640x360:r=24:d=5 -vf "drawtext=text='Alex Example  /  Computing':fontsize=32:fontcolor=white:x=(w-tw)/2:y=150,drawbox=y=250:h=6:color=orange:t=fill,drawtext=text='TRIAL':fontcolor=white:x=20+90*t:y=270" -pix_fmt yuv420p -movflags +faststart samples/introduction.mp4
