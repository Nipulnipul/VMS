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
("h","XAMPP + PHP/MySQL Setup: Problems and Fixes"),
("h","Part 1 – Setting up the environment"),
("h","Problem 1: MySQL cannot start because port 3306 is already in use."),
("p","The XAMPP article identifies a MySQL port conflict as a common Windows setup problem. MySQL normally uses port 3306. If another database service is already using that port, XAMPP MySQL may fail to start. This is Error 2 in the linked article."),
("h","How I would identify the issue:"),
("p","I would check the MySQL message in the XAMPP Control Panel and confirm whether it reports that port 3306 is already in use. The message is needed before treating a startup failure as a port conflict."),
("h","Fix described in the article:"),
("p","If the port is confirmed as occupied, the article describes moving XAMPP MySQL to port 3307 in both the client and server sections of my.ini. phpMyAdmin and the project database connection would also need to use the same port."),
("h","Result:"),
("p","This gives me a consistent troubleshooting route for the project. I have not confirmed a port conflict on this computer, so this is recorded as a setup case from the article rather than a fault I observed.")
],
[
("h","Problem 2: XAMPP reports that MySQL shut down unexpectedly."),
("p","The article explains that “MySQL shutdown unexpectedly” is a general message. It does not identify the cause by itself. Possible causes include a port conflict, an issue with MySQL data files, or a file access problem. This is Error 3 in the linked article."),
("h","How I would identify the issue:"),
("p","I would first read the MySQL error log and use its final relevant lines to distinguish a port problem from a data-file or permissions problem. This prevents me from assuming that the message has one cause."),
("h","Fix described in the article:"),
("p","The first action is diagnosis through the error log. If the log indicates damaged data files, the article advises copying the complete data folder before attempting any repair. I would preserve the existing database files and follow a repair procedure only after confirming the cause."),
("h","Result:"),
("p","The error log gives a more useful basis for deciding what to do. I would not treat a generic shutdown message as proof that database files should be replaced.")
],
[
("h","Part 2 – Applying the setup checks to my project"),
("h","Problem 3: The database port must match the project connection."),
("p","Changing a MySQL port in XAMPP would affect the Vehicle Transport Management System because its PHP bootstrap builds the database connection using the port in the local configuration."),
("h","How I identified the issue:"),
("p","I reviewed app/bootstrap.php. The PDO connection uses the configured database host, port, name and character set. The README identifies database/schema.sql as the file to import."),
("h","Fix / action:"),
("p","If XAMPP MySQL had to move to another port, I would make the application setting and phpMyAdmin setting agree with the MySQL server port. I would then confirm the connection in the local environment."),
("img","project-structure.png"),
("cap","Figure 3.1: Project folders showing the database schema and PHP application files."),
("h","Result:"),
("p","I identified where the schema is stored and how the application receives its database port. The workspace review does not confirm a successful import or database connection.")
],
[
("h","Problem 4: The README refers to a configuration example that is missing."),
("p","The README says to copy config.example.php to config.php. The project root I inspected contains config.php but does not contain config.example.php. This made the setup instruction unclear."),
("h","How I identified the issue:"),
("p","I compared the README step with the root files and the startup code. app/bootstrap.php loads config.php from the project root."),
("h","Fix / action:"),
("p","I noted that the README should be corrected to reflect the supplied project files, or the missing example should be provided. I did not assume that the configuration described in the README had been applied."),
("img","readme-setup.png"),
("cap","Figure 3.2: XAMPP setup instructions from the project README."),
("h","Result:"),
("p","The difference between the setup guide and the available files is clear. The local configuration file exists, but I did not inspect or reproduce its values in this chapter.")
],
[
("h","Part 3 – First run and local interface"),
("h","Problem 5: I needed to understand the first-run step."),
("p","After the web server and database are ready, the README directs the developer to create the first administrator. I reviewed the actual setup view to understand what information this step requires."),
("h","Fix / action:"),
("p","The form asks for a full name, username and password. These fields are required, and the password field specifies a minimum length of ten characters."),
("img","setup-screen.png"),
("cap","Figure 3.3: First administrator setup page preview with no account information entered."),
("h","Result:"),
("p","I identified the next screen in the setup sequence. The image is a preview of the project form and does not show a completed account or a live database session.")
],
[
("h","Reflection"),
("p","The two XAMPP errors I selected from the article are a MySQL port conflict and an unexpected MySQL shutdown. They require different evidence. A port message points to a port conflict, while an unexpected shutdown needs an error-log review to identify the cause."),
("p","I also learned that a server port change must be reflected in the project’s database connection settings. The project uses a local PHP configuration and a schema file under database. These details helped me connect the general XAMPP guidance to my own system."),
("p","I verified the project files and the available XAMPP PHP command-line version, which reports PHP 8.0.30. I could not confirm from this workspace that Apache and MySQL started or that the schema was imported. I would record those results after checking them in my local XAMPP session."),
("h","Reference"),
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
        run.font.name="Calibri"; run.font.size=Pt(size)
        run.bold=kind in ("h","sub")
        run.italic=kind=="cap"
    if y<60: raise ValueError(f"Page {i+1} overflow at {y}")
    pdf.showPage()
pdf.save()
doc.save(str(stem)+".docx")
