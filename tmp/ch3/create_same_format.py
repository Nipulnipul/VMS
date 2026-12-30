from pathlib import Path
import sys
from xml.sax.saxutils import escape
sys.path.insert(0, str(Path("tmp/pylibs").resolve()))
from docx import Document
from docx.shared import Inches, Pt
from reportlab.pdfgen import canvas
from reportlab.lib.pagesizes import letter
from reportlab.lib.styles import ParagraphStyle
from reportlab.platypus import Paragraph
from reportlab.lib.utils import ImageReader
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from PIL import Image

asset = Path("tmp/ch3")
pages = [
[
("h","Master of Information Technology"),
("h","Independent Study (MIT4301) – Chapter 3"),
("sub","Vehicle Transport Management System"),
("h","XAMPP + PHP/MySQL Setup: Problems and Fixes"),
("h","Part 1 – Setting up the environment"),
("h","Problem 1: I needed to confirm which PHP installation was available."),
("p","I was unsure whether the PHP command I was using belonged to the XAMPP installation. I checked the PHP executable in C:\\xampp\\php and read its version output."),
("h","Fix / action:"),
("p","I ran the PHP executable supplied in the XAMPP folder and recorded the version shown by the command line."),
("h","Result:"),
("p","The XAMPP PHP command-line interpreter reported PHP 8.0.30. This confirmed the PHP version available for command-line work. It did not confirm that Apache or MySQL had started.")
],
[
("h","Problem 2: I was unsure which folder Apache should serve."),
("p","The project root contains application folders as well as the README. The PHP front controller is inside public, so opening the project root would not use the documented web entry point."),
("h","How I identified the issue:"),
("p","I compared the README launch instructions with the actual project structure and located public/index.php."),
("h","Fix / action:"),
("p","The README points Apache to the public folder. For the basic XAMPP setup it gives a localhost URL ending in /public/."),
("img","project-structure.png"),
("cap","Figure 3.1: Project folders showing the public web entry point and application files."),
("h","Result:"),
("p","I identified the folder that should be served when opening the prototype in a browser.")
],
[
("h","Part 2 – Database and connection"),
("h","Problem 3: I needed to identify the correct database schema file."),
("p","Before importing a database, I needed to know which SQL file belonged to this application. The repository contains a database folder with a schema.sql file."),
("h","How I identified the issue:"),
("p","I checked the README setup steps and confirmed that database/schema.sql exists in the supplied project folder."),
("h","Fix / action:"),
("p","The documented setup is to start MySQL, open phpMyAdmin and import database/schema.sql. I recorded this as the intended import path so I could select the project schema rather than an unrelated SQL file."),
("h","Result:"),
("p","The project schema file and documented import step are clear. I could not confirm from this workspace that the import was completed or that the PHP application connected to the database.")
],
[
("h","Problem 4: The README refers to a configuration example that is missing."),
("p","The README instructs the developer to copy config.example.php to config.php. When I checked the project root, I found config.php, but no config.example.php. This was the main setup instruction that confused me because the named source file was unavailable."),
("h","How I identified the issue:"),
("p","I compared the README file name with the files present in the project root."),
("h","Fix / action:"),
("p","I noted the mismatch instead of assuming that the example file existed. The setup documentation should be corrected to match the supplied project files, or the missing example should be provided."),
("img","readme-setup.png"),
("cap","Figure 3.2: README excerpt showing the setup instructions that I compared with the project files."),
("h","Result:"),
("p","I separated the documented setup step from the files actually available. This avoids recording an unverified configuration step as completed.")
],
[
("h","Part 3 – First run and local interface"),
("h","Problem 5: I needed to understand what happens after database preparation."),
("p","The README directs the developer to create the first administrator after opening the application. I wanted to know what information the first-run page requests before considering the setup complete."),
("h","How I identified the issue:"),
("p","I reviewed the setup view in the project. It asks for a full name, username and password, and marks each field as required."),
("h","Fix / action:"),
("p","I traced the documented first-run step to the actual setup page. The form specifies a minimum password length of ten characters, and the page is intended for creating the first administrator account."),
("img","setup-screen.png"),
("cap","Figure 3.3: First administrator setup page. This preview contains no entered account information."),
("h","Result:"),
("p","I understood the next interface step in the setup sequence. The screenshot shows the project form and does not claim that an administrator account was created.")
],
[
("h","Problem 6: I could not treat the PHP version as proof of a complete setup."),
("p","Finding a working PHP command was useful, but it did not show that Apache was serving the project or that MySQL was available to the application. I needed to distinguish an installed tool from a verified end-to-end setup."),
("h","Fix / action:"),
("p","I recorded only the checks supported by the available evidence: the project folder structure, the schema file, the README instructions, the setup form and the PHP command-line version. Apache startup, database import and live application access remain steps to confirm in the local XAMPP session."),
("h","Result:"),
("p","The setup path is clearer, and the missing configuration example is documented as a repository issue. I learned to compare instructions with the project files and to verify each part of the local environment before describing it as working."),
("h","Reflection"),
("p","As a postgraduate student, I found that careful setup notes are part of understanding the system. Recording the tool version, locating the web entry point and checking the schema gave me a more reliable basis for later development and evaluation chapters.")
]
]

pdfmetrics.registerFont(TTFont("Calibri","C:/Windows/Fonts/calibri.ttf"))
pdfmetrics.registerFont(TTFont("CalibriBold","C:/Windows/Fonts/calibrib.ttf"))
out=Path("output")
out.mkdir(exist_ok=True)
stem=out/"Chapter3_Tools_Setup_Vehicle_Transport"
pdf=canvas.Canvas(str(stem)+".pdf",pagesize=letter)
pdf.setTitle("Chapter 3 – Getting My Tools Working")
doc=Document()
sec=doc.sections[0]
sec.page_width,sec.page_height=Inches(8.5),Inches(11)
sec.top_margin=sec.bottom_margin=Inches(0.85)
sec.left_margin=sec.right_margin=Inches(0.9)
for i,items in enumerate(pages):
    if i: doc.add_page_break()
    y=735
    for kind,text in items:
        if kind=="img":
            path=asset/text
            w0,h0=Image.open(path).size
            scale=min(468/w0,255/h0)
            w,h=w0*scale,h0*scale
            y-=h
            pdf.drawImage(ImageReader(str(path)),72,y,w,h)
            p=doc.add_paragraph()
            p.paragraph_format.space_after=Pt(4)
            p.add_run().add_picture(str(path),width=Pt(w))
            y-=5
            continue
        bold=kind in ("h","sub")
        size=15 if kind=="sub" else (11.5 if bold else (9.5 if kind=="cap" else 11))
        para=Paragraph(escape(text),ParagraphStyle("body",fontName="CalibriBold" if bold else "Calibri",fontSize=size,leading=size*1.25))
        _,height=para.wrap(468,735)
        y-=height
        para.drawOn(pdf,72,y)
        y-=8 if kind in ("h","sub") else 7
        p=doc.add_paragraph()
        p.paragraph_format.space_after=Pt(7)
        p.paragraph_format.line_spacing=1.05
        run=p.add_run(text)
        run.font.name="Calibri"
        run.font.size=Pt(size)
        run.bold=kind in ("h","sub")
        run.italic=kind=="cap"
    if y<60: raise ValueError(f"Page {i+1} overflow at {y}")
    pdf.showPage()
pdf.save()
doc.save(str(stem)+".docx")
