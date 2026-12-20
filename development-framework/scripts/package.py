"""Export only runtime files and synthetic examples from the companion app."""
from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED
import argparse

parser = argparse.ArgumentParser()
parser.add_argument('--app', type=Path, default=Path('assignment'))
parser.add_argument('--pdf', type=Path)
args = parser.parse_args()
files = """compose.yaml Dockerfile .dockerignore setup.sh database/schema.sql
.env.example ops.sh src/runtime.php database/resilience.sql public/reserve.php src/control.php src/ops.php src/worker.php src/common.php src/range.php public/index.php public/submit.php public/preview.php
public/style.css public/js/jquery.min.js public/js/LICENSE.txt public/js/form.js
samples/application.pdf samples/introduction.mp4 samples/applicants.csv""".split()
out = Path('dist')
out.mkdir(exist_ok=True)
with ZipFile(out / ('ITO-Assessment.zip' if args.pdf else 'Application.zip'),'w',ZIP_DEFLATED) as z:
    for name in files:
        path = args.app / name
        if not path.resolve().is_relative_to(args.app.resolve()):
            raise ValueError(name)
        z.write(path,name)
    z.write(Path(__file__).resolve().parents[2]/"docs/OPERATIONS.md","OPERATIONS.md")
    if args.pdf:
        z.write(args.pdf,'Technical_Assessment.pdf')
    else:
        z.write(args.app/'README.md','README.md')
