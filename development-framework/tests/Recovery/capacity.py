"""Disposable project only. Run after setup with PROCESSING=verify, QUEUE_LIMIT=3 and no worker."""
import json
import csv
import os
import subprocess
import time
from pathlib import Path
from playwright.sync_api import sync_playwright

assert os.environ['COMPOSE_PROJECT_NAME'].startswith('res')
assert os.environ['PROCESSING']=='verify' and os.environ['QUEUE_LIMIT']=='3'
url='http://127.0.0.1:'+os.environ['WEB_PORT']

def compose(*args):
    return subprocess.check_output(['docker','compose',*args],text=True).strip()

def mode(value):
    compose('exec','-T','web','php','/var/www/src/ops.php',value)

def sql(statement):
    return compose('exec','-T','db','sh','-c','MYSQL_PWD="$MYSQL_PASSWORD" mysql -N -uadmission admission -e "$1"','sql',statement)

def fixture(name,mime):
    return dict(name=name,mimeType=mime,buffer=Path('samples',name).read_bytes())

data=dict(next(csv.DictReader(open('samples/applicants.csv'))),agree='yes',
          pdf=fixture('application.pdf','application/pdf'),video=fixture('introduction.mp4','video/mp4'))

with sync_playwright() as p:
    browser=p.chromium.launch(executable_path=os.getenv('TRIAL_BROWSER','/usr/bin/chromium'))
    pages=[browser.new_page() for _ in range(4)]
    for page in pages:
        page.goto(url)
    tokens=[{k:page.locator('[name='+k+']').input_value() for k in ('csrf','request')} for page in pages]
    def reserve(i):
        return pages[i].request.post(url+'/reserve.php',form=tokens[i])
    def upload(i):
        return pages[i].request.post(url+'/submit.php',multipart={**data,**tokens[i]})
    def preview(i,ref):
        return pages[i].request.get(url+'/preview.php?type=pdf&ref='+ref).status

    def ops(*args):
        return json.loads(subprocess.check_output(['bash','ops.sh',*args],text=True))
    def instance(service):
        return subprocess.check_output(['docker','inspect','--format','{{.Id}} {{.State.StartedAt}}',compose('ps','-q',service)])
    original = [instance('web'),instance('db')]
    ops('set','active_uploads','1')
    ops('set','retry_after','19')
    assert reserve(0).ok
    busy=reserve(1)
    assert busy.status==429 and busy.headers['retry-after']=='19'
    assert ops('set','storage_limit_mb','5')['effective']['storage_limit_mb']==5
    assert ops('set','max_video_mb','2')['effective']['max_video_mb']==2
    ops('set','max_pdf_mb','1')
    assert subprocess.run(['bash','ops.sh','set','max_pdf_mb','6']).returncode==2
    pages[1].reload()
    assert pages[1].locator('[name=pdf]').get_attribute('data-limit')=='1'
    assert pages[0].request.post(url+'/reserve.php',form={**tokens[0],'pdf_bytes':'1048577'}).status==422
    assert pages[0].request.post(url+'/submit.php',multipart={**data,**tokens[0],
        'pdf':dict(data['pdf'],buffer=data['pdf']['buffer']+bytes(1048576))}).status==422
    assert ops('unset','max_pdf_mb')['effective']['max_pdf_mb']==5
    assert ops('restore','normal')['overrides']=={}
    assert ops('history')[0]['operation']=='restore normal'
    sql('UPDATE reservations SET expires=NOW()-INTERVAL 1 SECOND')
    print('Live capacity, retry, size, ceiling and history checks passed')
    mode('maintenance')
    result=reserve(0)
    assert result.status==503 and result.headers['retry-after']=='300'
    mode('emergency')
    assert upload(0).status==409
    # Distinct cookies and live HTTP requests exercise the shared database lock.
    from concurrent.futures import ThreadPoolExecutor
    from urllib.request import Request, urlopen
    from urllib.error import HTTPError
    from urllib.parse import urlencode
    requests = [Request(url+'/reserve.php',data=urlencode(tokens[i]).encode(),
                headers={'Cookie':'; '.join(c['name']+'='+c['value'] for c in page.context.cookies())})
                for i,page in enumerate(pages)]
    def send(req):
        try:
            with urlopen(req,timeout=10) as response:
                return response.status
        except HTTPError as error:
            return error.code
    with ThreadPoolExecutor(max_workers=4) as pool:
        assert sorted(pool.map(send,requests))==[200,200,429,429]
    sql('UPDATE reservations SET expires=NOW()-INTERVAL 1 SECOND')
    assert reserve(0).ok and reserve(0).ok and reserve(1).ok
    result=reserve(2)
    assert result.status==429 and result.headers['retry-after']=='120'
    sql('UPDATE reservations SET expires=NOW()-INTERVAL 1 SECOND')
    assert upload(1).status==409
    print('Maintenance, two-slot limit, duplicate reservation and expiry passed')
    mode('peak')
    ops('set','queue_limit','1')
    refs=[]
    for i in range(3):
        assert reserve(i).ok
        response=upload(i)
        assert response.status==202, response.text()
        ref=response.json()['reference']
        refs.append(ref)
        if i==0:
            assert reserve(1).status==503
            ops('unset','queue_limit')
        assert preview(i,ref)==423
        assert upload(i).json()['reference']==ref and reserve(i).json()['reference']==ref
    assert sql('SELECT COUNT(*) FROM processing_jobs')=='3'
    assert reserve(3).status==503
    print('Duplicate replay, hold and full queue passed')
    # Simulate a lost worker lease and a mandatory check with no scanner service.
    sql("UPDATE processing_jobs SET status='running',available=NOW()-INTERVAL 1 SECOND, attempts=1 WHERE reference='"+refs[0]+"'")
    sql("UPDATE processing_jobs SET scan_required=1,attempts=2 WHERE reference='"+refs[1]+"'")
    assert ops('pause','processing')['paused']
    compose('up','-d','--no-build','worker')
    worker=instance('worker')
    time.sleep(4)
    assert sql("SELECT SUM(attempts) FROM processing_jobs")=='3'
    assert not ops('resume','processing')['paused']
    for _ in range(60):
        if sql("SELECT COUNT(*) FROM processing_jobs WHERE status IN ('ready','failed')")=='3':
            break
        time.sleep(1)
    assert preview(0,refs[0])==200 and preview(2,refs[2])==200
    assert preview(1,refs[1])==423
    assert sql("SELECT COUNT(*) FROM processing_jobs WHERE status='failed' AND attempts=3")=='1'
    assert reserve(3).ok
    mode('normal')
    assert worker==instance('worker')
    assert original==[instance('web'),instance('db')]
    print('Same web, db and worker IDs and startup timestamps')
    browser.close()
    print('Lease recovery, worker drain and fail-closed scanner outage passed')
