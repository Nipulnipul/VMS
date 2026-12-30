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

asset = Path("tmp/ch3")
pages = [
[
("h","Chapter 3 – Getting My Tools Working"),
("sub","Vehicle Transport Management System"),
("h","3.1 Introduction"),
("p","This chapter reflects on the development environment and project files used for my Vehicle Transport Management System. The project is a PHP and MySQL prototype intended to run locally with XAMPP. Reviewing the setup instructions alongside the files helped me understand how the web interface, PHP application and database fit together."),
("h","3.2 Understanding the Project Structure"),
("p","I first needed to identify where the main parts of the application were located. The public folder contains the entry point and user interface views. The app folder contains shared application logic and actions. The database folder contains the schema used to create the database tables."),
("img","project-structure.png"),
("cap","Figure 3.1: Main folders and files in the Vehicle Transport Management System workspace."),
("p","This structure helped me connect a visible screen to the code responsible for displaying it. For example, the first administrator setup screen is in public/views/setup.php, while public/index.php selects pages and handles the initial setup submission.")
],
[
("h","3.3 XAMPP and PHP"),
("p","The README describes XAMPP as the local environment for running Apache and MySQL. It directs the developer to import database/schema.sql through phpMyAdmin and open the public folder through localhost. This made the setup sequence easier to understand because the database preparation and web application launch are documented in one place."),
("p","I confirmed that the PHP command-line interpreter available with XAMPP reports PHP 8.0.30. That gave me a concrete version to record when considering compatibility. It confirms that PHP is installed in this environment, while the repository inspection alone does not establish that Apache and MySQL are running or that the application has connected to a database."),
("img","readme-setup.png"),
("cap","Figure 3.2: XAMPP setup directions from the project README."),
("h","3.4 A Setup Instruction That Needed Checking"),
("p","One detail initially confused me. The README says to copy config.example.php to config.php, but config.example.php is not present in the project root I inspected. The root does contain config.php. I therefore checked the files before following that step and recorded the mismatch instead of assuming the example file existed."),
("p","This showed me that setup instructions need to be compared with the actual project snapshot. The README should be updated to match the files provided, or an example configuration file should be added by the project author. I did not treat this documentation difference as proof that the database connection had succeeded.")
],
[
("h","3.5 First Administrator Setup"),
("p","The project includes a first-run page that asks for a full name, username and password to create the first administrator. The setup view marks these fields as required and specifies a minimum password length of ten characters. After the first account is saved, the page is intended to become unavailable for further initial setup."),
("img","setup-screen.png"),
("cap","Figure 3.3: First administrator setup form from the project interface. The image is a preview with no account information entered."),
("p","Seeing the setup form helped me understand what happens after the PHP application and database have been configured. It also gave me a clear starting point for explaining the user roles and features in later project chapters."),
("h","3.6 Reflection"),
("p","The most useful lesson from setting up this project was to follow the dependency order: identify the project folder, prepare the database schema, configure the application, and then open the local interface. I also learned to verify filenames and software versions instead of relying only on written instructions."),
("p","The available workspace supports a review of the project structure, the XAMPP instructions and the PHP version. It does not provide evidence that Apache and MySQL were started successfully or that a live database connection was completed. I would record those outcomes after confirming them in my own XAMPP session.")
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
            from PIL import Image
            w0,h0=Image.open(path).size
            scale=min(468/w0,270/h0)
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
        leading=size*1.25
        para=Paragraph(escape(text),ParagraphStyle("body",fontName="CalibriBold" if bold else "Calibri",fontSize=size,leading=leading))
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
