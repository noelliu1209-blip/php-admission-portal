"""Run only against a disposable local Compose project. Includes an outage test."""
import csv, os, subprocess, time
from pathlib import Path
from playwright.sync_api import sync_playwright

def compose(*args):
    return subprocess.check_output(['docker','compose',*args]).strip()

def counts():
    sql = "SELECT COUNT(*) FROM applications UNION ALL SELECT COUNT(*) FROM application_files"
    rows = compose('exec','-T','db','sh','-c','MYSQL_PWD="$MYSQL_PASSWORD" mysql -N -uadmission admission -e "'+sql+'"')
    return (*map(int,rows.split()),len(compose('exec','-T','web','ls','/private/uploads').split()))

url = 'http://127.0.0.1:'+os.getenv('WEB_PORT','8087')
sample = next(csv.DictReader(open('samples/applicants.csv')))
pdf = Path('samples/application.pdf')
video = Path('samples/introduction.mp4')
def upload(path, mime):
    return dict(name=path.name,mimeType=mime,buffer=path.read_bytes())

with sync_playwright() as p:
    browser = p.chromium.launch(executable_path=os.getenv('TRIAL_BROWSER','/usr/bin/chromium'))
    page = browser.new_page()
    page.set_default_timeout(8000)
    before = counts()
    page.goto(url)
    shots = os.getenv('SCREENSHOTS')
    if shots:
        page.screenshot(path=shots+'/form.png', full_page=True)
    for key,value in sample.items():
        field = page.locator('[name='+key+']')
        if key=='programme': field.select_option(value)
        else: field.fill(value)
    page.locator('[name=pdf]').set_input_files(pdf)
    page.locator('[name=video]').set_input_files(video)
    page.check('[name=agree]')
    page.click('button')
    page.wait_for_selector('.ref')
    saved = counts()
    assert saved == (before[0]+1,before[1]+2,before[2]+2)
    print('TC01 saved')
    page.reload()
    for tag,path in [('iframe',pdf),('video',video)]:
        link = url+page.locator(tag).get_attribute('src')
        assert page.request.get(link).body()==path.read_bytes()
        assert p.request.new_context().get(link).status==404
    assert page.request.get(link,headers={'Range':'bytes=2-6'}).body()==video.read_bytes()[2:7]
    assert page.request.get(link,headers={'Range':'bytes=999999-'}).status==416
    def wait_video(predicate):
        for _ in range(80):
            if page.eval_on_selector("video",predicate):
                return
            time.sleep(0.1)
        raise AssertionError(predicate)
    wait_video("v=>v.readyState>=1")
    page.locator("video").scroll_into_view_if_needed()
    page.eval_on_selector('video','v=>{v.muted=true;v.currentTime=2;return v.play()}')
    wait_video("v=>v.currentTime>2.2 && !v.paused")
    if shots:
        page.eval_on_selector('video','v=>v.pause()')
        page.locator('.ref').evaluate("el=>el.textContent='DEMO REFERENCE'")
        page.screenshot(path=shots+'/receipt.png', full_page=True)
    print('TC02 refreshed, retrieved both files, played and sought video, denied other session')
    page.set_viewport_size({'width':375,'height':812})
    page.goto(url)
    assert page.evaluate('document.documentElement.scrollWidth<=innerWidth')
    data = dict(sample,request=page.locator('[name=request]').input_value(),agree='yes',csrf=page.locator('[name=csrf]').input_value(),
                pdf=upload(pdf,'application/pdf'),video=upload(video,'video/mp4'))
    def submit(**extra):
        return page.request.post(url+'/submit.php',multipart={**data,**extra})
    assert submit(csrf='').status==403
    for change in [dict(email='bad'),dict(name=''),dict(programme='Unknown')]:
        assert submit(**change).status==422
    print('TC03 invalid fields rejected')
    for buf in [b'plain text', pdf.read_bytes()+bytes(5242880)]:
        assert submit(pdf=dict(data['pdf'],buffer=buf)).status==422
    assert counts()==saved
    print('TC04 wrong content and oversized PDF rejected')
    if os.getenv('TEST_OUTAGE')=='yes':
        compose('stop','db')
        try:
            response=submit()
            assert response.status==503 and response.json()=={'error':'Unable to save your application. Please try again later.'}
        finally:
            compose('up','-d','--wait','db')
        assert counts()==saved
        print('TC05 outage handled, counts unchanged')
    browser.close()
