from pathlib import Path
import re
import sys
from xml.sax.saxutils import escape
sys.path.insert(0, str(Path("tmp/pylibs").resolve()))
from docx import Document
from docx.shared import Inches, Pt
from reportlab.pdfgen import canvas
from reportlab.lib.pagesizes import letter
from reportlab.lib.styles import ParagraphStyle
from reportlab.platypus import Paragraph
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont

source = Path("tmp/create_chapter.ps1").read_text(encoding="utf-8-sig")
pages = re.findall(r"@'\n(.*?)\n'@", source, re.S)
pages[2] += "\nResult:\nThe application rejects mileage values that move backwards. On completion, it records the ending mileage and updates the vehicle's current mileage."
pages[3] = pages[3][pages[3].index("8.3.5"):]
split = pages[2].index("8.3.4")
pages[3] = pages[2][split:] + "\n" + pages[3]
pages[2] = pages[2][:split]
out = Path("output")
out.mkdir(exist_ok=True)
stem = out / "Chapter8_Debugging_Vehicle_Transport"
pdfmetrics.registerFont(TTFont("Calibri", "C:/Windows/Fonts/calibri.ttf"))
pdfmetrics.registerFont(TTFont("CalibriBold", "C:/Windows/Fonts/calibrib.ttf"))
pdf = canvas.Canvas(str(stem) + ".pdf", pagesize=letter)
pdf.setTitle("Chapter 8 - What Broke and What I Fixed")
doc = Document()
section = doc.sections[0]
section.page_width, section.page_height = Inches(8.5), Inches(11)
section.top_margin = section.bottom_margin = Inches(1)
section.left_margin = section.right_margin = Inches(1)
heading = re.compile(r"^(Chapter 8|8\.\d|[1-6]\. |Module:|Problem encountered:|How I identified the error:|Solution implemented:|Result:)")
for index, page in enumerate(pages):
    if index:
        doc.add_page_break()
    y = 720
    for line in page.splitlines():
        if not line.strip():
            continue
        bold = bool(heading.match(line))
        para = doc.add_paragraph()
        fmt = para.paragraph_format
        fmt.space_after = Pt(6 if bold else 8)
        fmt.space_before = Pt(0)
        fmt.line_spacing = 1.0
        run = para.add_run(line)
        run.font.name = "Calibri"
        run.font.size = Pt(11)
        run.bold = bold
        style = ParagraphStyle("body", fontName="CalibriBold" if bold else "Calibri",
                               fontSize=11, leading=13.2)
        p = Paragraph(escape(line), style)
        _, height = p.wrap(468, 720)
        y -= height
        if y < 72:
            raise ValueError(f"Page {index+1} overflow at {line[:40]}")
        p.drawOn(pdf, 72, y)
        y -= 6 if bold else 8
    pdf.showPage()
pdf.save()
doc.save(str(stem) + ".docx")
