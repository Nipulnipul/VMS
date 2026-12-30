from pathlib import Path
import sys
from xml.sax.saxutils import escape
sys.path.insert(0, str(Path("tmp/pylibs").resolve()))
from PIL import Image
from docx import Document
from docx.shared import Inches, Pt
from reportlab.pdfgen import canvas
from reportlab.lib.pagesizes import letter
from reportlab.lib.styles import ParagraphStyle
from reportlab.platypus import Paragraph
from reportlab.lib.utils import ImageReader
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont

base = Path("tmp/ch7")
for name in ["request-form", "requests", "maintenance"]:
    im = Image.open(base / (name + ".png"))
    im.crop((260, 75, im.width, im.height)).save(base / (name + "-detail.png"))

pages = [
[
("h", "Chapter 7 – Making the Naval Transport Management System Usable"),
("h", "7.1 Introduction"),
("p", "The usability of the Naval Transport Management System depends on how clearly users can move between transport requests, fleet records and journey activities. The PHP prototype presents these functions through a shared layout, with navigation options determined by the user’s role. This chapter examines the interface decisions that support these activities."),
("h", "7.2 Interface and Navigation"),
("p", "The application groups its navigation into Operations, Fleet, Journeys and Administration. The sidebar provides direct access to the relevant modules, while the page heading and breadcrumb establish the current location. The top bar retains the notification indicator and account menu. The page search box has been removed to simplify the header."),
("p", "Figure 7.1 illustrates the vehicle management view. The form and vehicle list appear side by side, allowing an administrator to enter a vehicle and review existing records within the same section."),
("img", "vehicles.png"),
("cap", "Figure 7.1: Vehicle management and role-based navigation."),
("note", "Figures in this chapter are browser-rendered previews of the application’s PHP views using fictional sample records.")
],
[
("h", "7.3 Interactive Transport Request Form"),
("p", "The New transport request page provides a structured form for entering the travel start, expected return, pickup location, destination, passenger count and purpose. Passenger information can be supplied when relevant. The paired date and route fields help users understand the information needed to describe a journey."),
("p", "Required fields use the browser’s built-in form validation. The passenger count is constrained to a range of 1 to 100. The submission handler also checks the travel period and passenger count, and returns the user to the form with a message when the values are invalid."),
("img", "request-form-detail.png"),
("cap", "Figure 7.2: Transport request form with journey and passenger fields."),
("p", "The Submit request and Cancel controls are placed together below the fields. This arrangement makes the main action visible while providing a route back to request history.")
],
[
("h", "7.4 Request Submission and Feedback"),
("p", "After a valid request is saved, the application redirects the user to request history and displays the message “Your transport request has been submitted.” Feedback on the destination page confirms the outcome and provides immediate access to the new record. Invalid travel periods or passenger counts produce a validation message on the request form."),
("h", "7.5 Viewing and Managing Requests"),
("p", "Request history presents the reference, requester, travel period, route, passenger count and current status. Users can filter records by status and expand the purpose and details section. Officers and administrators can approve or reject eligible requests, with a reason required for rejection."),
("p", "The status labels distinguish stages such as Submitted, Approved, Assigned and Completed. The available actions depend on the current status. An approved request can proceed to vehicle and Transport Assistant assignment."),
("img", "requests-detail.png"),
("cap", "Figure 7.3: Request history with status labels and review actions.")
],
[
("h", "7.6 Recording Vehicle Maintenance"),
("p", "The Maintenance page places the record form beside the maintenance history. The form captures the vehicle, maintenance date, type and mileage, with optional fields for a description and the next due date or mileage. This arrangement supports routine record entry and review within one view."),
("p", "The application checks required values and rejects negative mileage. When supplied, the next due date and mileage are also checked. A successful save displays a confirmation message and returns the user to the maintenance page."),
("img", "maintenance-detail.png"),
("cap", "Figure 7.4: Maintenance entry form and recorded maintenance history."),
("h", "7.7 Summary"),
("p", "The interface brings navigation, structured forms and status feedback together across the transport workflow. The previews illustrate the layout with sample records. Further usability evaluation could examine how quickly users locate requests and interpret status changes during a complete booking task.")
]
]

pdfmetrics.registerFont(TTFont("Calibri", "C:/Windows/Fonts/calibri.ttf"))
pdfmetrics.registerFont(TTFont("CalibriBold", "C:/Windows/Fonts/calibrib.ttf"))
out = Path("output")
out.mkdir(exist_ok=True)
stem = out / "Chapter7_Usability_Naval_Transport"
pdf = canvas.Canvas(str(stem) + ".pdf", pagesize=letter)
pdf.setTitle("Chapter 7 – Making the Naval Transport Management System Usable")
doc = Document()
section = doc.sections[0]
section.page_width, section.page_height = Inches(8.5), Inches(11)
section.top_margin = section.bottom_margin = Inches(1)
section.left_margin = section.right_margin = Inches(1)
for n, items in enumerate(pages):
    if n:
        doc.add_page_break()
    y = 720
    for kind, content in items:
        if kind == "img":
            path = base / content
            width, height = Image.open(path).size
            scale = min(468 / width, 300 / height)
            w, h = width * scale, height * scale
            y -= h
            pdf.drawImage(ImageReader(str(path)), 72, y, w, h)
            p = doc.add_paragraph()
            p.paragraph_format.space_after = Pt(3)
            p.add_run().add_picture(str(path), width=Pt(w))
            y -= 5
            continue
        bold = kind == "h"
        size = 11 if kind in ("h", "p") else 9.5
        style = ParagraphStyle("text", fontName="CalibriBold" if bold else "Calibri",
                               fontSize=size, leading=size * 1.22)
        p = Paragraph(escape(content), style)
        _, h = p.wrap(468, 720)
        y -= h
        p.drawOn(pdf, 72, y)
        y -= 7
        para = doc.add_paragraph()
        para.paragraph_format.space_after = Pt(7)
        para.paragraph_format.line_spacing = 1.0
        run = para.add_run(content)
        run.font.name = "Calibri"
        run.font.size = Pt(size)
        run.bold = bold
        run.italic = kind in ("cap", "note")
    if y < 65:
        raise ValueError(f"Page {n+1} overflow: {y}")
    pdf.showPage()
pdf.save()
doc.save(str(stem) + ".docx")
