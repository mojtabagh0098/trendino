"""Prints help.html to help.pdf with Chrome, in two passes: the page numbers of the contents come from the first one.

    python3 docs/help/build.py [path to Chrome]
"""
import pathlib, re, subprocess, sys, tempfile
from pypdf import PdfReader

here = pathlib.Path(__file__).resolve().parent
chrome = sys.argv[1] if len(sys.argv) > 1 else 'google-chrome'
html = (here / 'help.html').read_text('utf-8')
sections = re.findall(r'<h2(?: class="flow")? id="(\w+)">(.*?)</h2>', html)
fa = str.maketrans('0123456789', '۰۱۲۳۴۵۶۷۸۹')


def render(pages):
    toc = ''.join(f'<li><a href="#{i}"><span>{t}</span><span>{str(pages.get(i, 0)).translate(fa)}</span></a></li>' for i, t in sections)
    page = here / '.help-print.html'
    page.write_text(html.replace('<!--TOC-->', toc), 'utf-8')
    with tempfile.TemporaryDirectory() as profile:
        subprocess.run([chrome, '--headless=new', '--no-sandbox', f'--user-data-dir={profile}', '--no-pdf-header-footer',
                        '--virtual-time-budget=8000', f'--print-to-pdf={here / "help.pdf"}', page.as_uri()],
                       check=True, stderr=subprocess.DEVNULL)
    page.unlink()
    pdf = PdfReader(here / 'help.pdf')
    return {name.lstrip('/'): pdf.get_destination_page_number(d) + 1 for name, d in pdf.named_destinations.items()}


pages = render(render({}))
print('صفحه‌ها:', len(PdfReader(here / 'help.pdf').pages), pages)
