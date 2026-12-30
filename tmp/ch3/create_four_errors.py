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

asset=Path("tmp/ch3")
pages=[
[
("h","Master of Information Technology"),
("h","Independent Study (MIT4301) – Chapter 3"),
("sub","Vehicle Transport Management System"),
("h","Getting My Tools Working: PHP and XAMPP Errors"),
("h","Part 1 – PHP errors"),
("h","Problem 1: PHP reports a parse error."),
("p","A parse error happens when PHP cannot interpret the syntax in a file. The Better Stack article lists missing punctuation, unmatched brackets and incomplete code as possible causes. I selected this as PHP Error 1 from the article."),
("h","How I would identify the issue:"),
("p","I would use the filename and line number in the PHP message to locate the code. I would then check the nearby quotes, parentheses, braces and statement endings."),
("h","Fix / action:"),
("p","I would correct the specific syntax issue and run PHP's syntax check on the affected file before reopening the related page."),
("h","Result:"),
("p","The syntax check would confirm whether the file parses. This is a troubleshooting example from the article. I have not recorded a parse error in this project.")
],
[
("h","Problem 2: PHP cannot open an included file."),
("p","The article calls this “Failed to open stream: No such file or directory.” It can occur when an include or require statement points to a missing file or uses an incorrect path. I selected this as PHP Error 2."),
("h","How I would identify the issue:"),
("p","I would read the warning for the missing filename and the PHP file that tried to load it. I would compare that path with the project's folder structure."),
("h","Fix / action:"),
("p","I would check that the file exists and make the include path relative to the PHP file that uses it. In this project, app/bootstrap.php loads the configuration from the project root, and public/index.php loads views from the public/views folder."),
("img","project-structure.png"),
("cap","Figure 3.1: Project folder structure used to check PHP include and view paths."),
("h","Result:"),
("p","Checking the path against the actual folder structure gives a clear way to resolve this error if it occurs.")
],
[
("h","Part 2 – XAMPP and MySQL errors"),
("h","Problem 3: MySQL cannot start because port 3306 is already in use."),
("p","The XAMPP article identifies a MySQL port conflict as Error 2. MySQL commonly uses port 3306. If another database service is already using that port, the XAMPP MySQL module may fail to start."),
("h","How I would identify the issue:"),
("p","I would check the MySQL message in the XAMPP Control Panel and confirm whether it reports that port 3306 is in use. I would identify the cause before changing settings."),
("h","Fix described in the article:"),
("p","If a conflict is confirmed, the article describes changing the XAMPP MySQL port to 3307 in the client and server sections of my.ini. The phpMyAdmin port and the application's database connection must then match the MySQL setting."),
("h","Result:"),
("p","This provides a specific route for a confirmed port conflict. I have not confirmed that port 3306 is occupied in my project environment.")
],
[
("h","Problem 4: XAMPP reports that MySQL shut down unexpectedly."),
("p","This is Error 3 in the XAMPP article. The message is general and does not identify a single cause. A port conflict, a data-file problem or a file-access problem can each require a different response."),
("h","How I would identify the issue:"),
("p","I would read the MySQL error log and use its final relevant lines to distinguish the cause. The article recommends checking the log instead of making changes based only on the Control Panel message."),
("h","Fix / action:"),
("p","I would follow the repair steps for the cause shown in the log. If data files appear damaged, I would preserve a full copy of the MySQL data folder before attempting a repair."),
("h","Result:"),
("p","Reading the log first helps avoid treating every unexpected shutdown as the same problem. This remains an example from the article, not an incident verified on my computer.")
],
[
("h","Part 3 – Applying the setup guidance to my project"),
("h","Problem 5: The project connection must match the MySQL port."),
("p","The project uses app/bootstrap.php to build a PDO connection using database settings from the root config.php file. If XAMPP's MySQL port were changed, the project setting would need to match it."),
("h","How I identified the issue:"),
("p","I reviewed the connection code and the README setup steps. The README names database/schema.sql as the schema to import through phpMyAdmin."),
("h","Fix / action:"),
("p","I would keep the XAMPP MySQL port, phpMyAdmin port and the project's configured database port consistent. I also found that the README asks for config.example.php, which is absent from the project root I inspected. The README needs clarification for the supplied files."),
("img","readme-setup.png"),
("cap","Figure 3.2: Project README setup steps, including the configuration-file instruction."),
("h","Result:"),
("p","I identified the project files and settings that relate to the two XAMPP errors. The available workspace does not confirm a database import or live connection.")
],
[
("h","Problem 6: I needed to understand the first-run stage."),
("p","After the web and database services are configured, the README directs the developer to create the first administrator. The setup page requests a full name, username and password."),
("h","Fix / action:"),
("p","I traced this step to the project's setup view. Its fields are required, and the password field specifies a minimum length of ten characters."),
("img","setup-screen.png"),
("cap","Figure 3.3: First administrator setup page preview with no account information entered."),
("h","Reflection"),
("p","The PHP article's first two errors concern syntax and file paths. The XAMPP article's second and third errors concern MySQL startup. Each needs a different clue, such as a PHP filename and line number or the MySQL error log."),
("p","I confirmed the XAMPP PHP command-line version as 8.0.30 and identified the project's schema, connection code and setup form. I could not confirm that Apache and MySQL started or that the schema was imported, so I have described the four selected errors as troubleshooting examples rather than claiming they happened."),
("h","References"),
("p","Ulili, S. (2024, February 16). “12 Common Errors in PHP and How to Fix Them.” Better Stack Community. Errors 1 and 2."),
("p","https://betterstack.com/community/guides/scaling-php/php-errors/"),
("p","Le, T. (2026, September 3). “9 Common XAMPP Errors on Windows and How to Fix Them.” JLV Extension. Errors 2 and 3."),
("p","https://blog.jlvextension.com/tutorials/9-common-xampp-errors-on-windows/")
]
]
pdfmetrics.registerFont(TTFont("Calibri","C:/Windows/Fonts/calibri.ttf"))
pdfmetrics.registerFont(TTFont("CalibriBold","C:/Windows/Fonts/calibrib.ttf"))
out=Path("output"); out.mkdir(exist_ok=True)
stem=out/"Chapter3_Tools_Setup_Vehicle_Transport"
pdf=canvas.Canvas(str(stem)+".pdf",pagesize=letter)
pdf.setTitle("Chapter 3 – Getting My Tools Working")
doc=Document()
sec=doc.sections[0]
sec.page_width,sec.page_height=Inches(8.5),Inches(11)
sec.top_margin=sec.bottom_margin=Inches(.85)
sec.left_margin=sec.right_margin=Inches(.9)
for i,items in enumerate(pages):
    if i: doc.add_page_break()
    y=735
    for kind,text in items:
        if kind=="img":
            path=asset/text
            w0,h0=Image.open(path).size
            scale=min(468/w0,245/h0)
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
        run.font.name="Calibri"; run.font.size=Pt(size)
        run.bold=kind in ("h","sub"); run.italic=kind=="cap"
    if y<60: raise ValueError(f"Page {i+1} overflow at {y}")
    pdf.showPage()
pdf.save()
doc.save(str(stem)+".docx")
