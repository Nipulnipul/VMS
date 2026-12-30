from PIL import Image, ImageDraw, ImageFont
from pathlib import Path
W,H=1500,980
im=Image.new("RGB",(W,H),"#071426")
d=ImageDraw.Draw(im)
font_path="C:/Windows/Fonts/calibri.ttf"
bold_path="C:/Windows/Fonts/calibrib.ttf"
title=ImageFont.truetype(bold_path,44)
head=ImageFont.truetype(bold_path,27)
body=ImageFont.truetype(font_path,23)
small=ImageFont.truetype(font_path,19)
d.text((75,55),"Vehicle Transport Management System",font=title,fill="#f4f7fb")
d.text((78,115),"Project folder structure",font=body,fill="#50d0e8")
def box(x,y,w,h,label,items):
    d.rounded_rectangle((x,y,x+w,y+h),radius=18,fill="#10253d",outline="#29435e",width=2)
    d.text((x+24,y+20),label,font=head,fill="#f2c04c")
    yy=y+65
    for item in items:
        d.text((x+25,yy),"• "+item,font=body,fill="#d6e1ed")
        yy += 41
box(72,195,420,688,"Project root",["README.md","config.php","schema.sql","database/","app/","public/"])
box(545,195,400,300,"app/",["actions/","auth.php","bootstrap.php","helpers.php"])
box(545,535,400,348,"public/",["index.php","assets/","views/","setup.php","login.php"])
box(1000,195,420,300,"database/",["schema.sql"])
box(1000,535,420,348,"public/views/",["dashboard.php","new_request.php","requests.php","vehicles.php","maintenance.php"])
d.line((492,332,545,332),fill="#50d0e8",width=4)
d.line((492,630,545,630),fill="#50d0e8",width=4)
d.line((945,280,1000,280),fill="#50d0e8",width=4)
d.line((945,690,1000,690),fill="#50d0e8",width=4)
d.text((75,920),"Based on the files present in the project workspace",font=small,fill="#91a4b8")
Path("tmp/ch3").mkdir(exist_ok=True)
im.save("tmp/ch3/project-structure.png")
