$ErrorActionPreference = 'Stop'
$root = (Get-Location).Path
$output = Join-Path $root 'output'
New-Item -ItemType Directory -Force $output | Out-Null
$pages = @(
@'
Chapter 8 – What Broke and What I Fixed
8.1 Introduction
This chapter describes the debugging approach relevant to the Vehicle Transport Management System. It explains the problems that can arise when requests, vehicle assignments and trip records move through the system, and the handling implemented in the PHP application.
8.2 Systematic Debugging Approach
I would use the following steps to investigate a problem in the prototype.
1. Identifying the error
First, I would note the page, the action and the message shown to the user. For a booking problem, I would also record the request status and the selected travel period.
2. Reproducing the error
I would repeat the same action with sample records and note whether the result changes with the request status or the values entered.
3. Investigating the cause
I would compare the form fields with the values handled by the PHP action and the relevant database records. For assignments, I would also compare the requested dates with existing bookings.
4. Implementing the correction
I would update the relevant form or processing logic after identifying the cause. The change should preserve the existing request and trip workflow.
5. Retesting the functionality
I would repeat the original action with the same values, then try a valid case to check that normal processing still works.
6. Checking related modules
Finally, I would check the request history, trip list and vehicle mileage where the change affects those records.
'@,
@'
8.3 Errors Encountered and Solutions
8.3.1 Error 1 – Invalid Travel Request
Module: Transport Request
Problem encountered:
A request can contain incomplete journey details or an expected return time that does not follow the travel start. Such entries make the travel period difficult to schedule.
How I identified the error:
The Request a vehicle form contains travel start, expected return, pickup location, destination, passenger count and purpose. I would compare the values entered with the requirements of the submission action.
Solution implemented:
The form marks the main journey fields as required. The passenger count field accepts values from 1 to 100. The processing logic should also be checked with a return time earlier than the start when testing this case.
Result:
The form guides the requester to supply the information needed for review. A separate submission test is needed to confirm how an invalid travel period is handled.
8.3.2 Error 2 – Request Reviewed More Than Once
Module: Request Review
Problem encountered:
An officer may open a request while another officer is reviewing it. A second decision could otherwise replace the first decision.
How I identified the error:
I compared the review action with the request status shown in the history table. The action only updates requests that are submitted or under review.
Solution implemented:
The update checks the current status. If no row is updated, the application displays a message that the request has already been reviewed. Rejection also requires a reason.
Result:
The review action preserves an existing decision when the request is no longer eligible for review.
'@,
@'
8.3.3 Error 3 – Overlapping Vehicle or Assistant Assignment
Module: Vehicle Assignment
Problem encountered:
A vehicle or Transport Assistant may appear available while already assigned to a journey during the same period.
How I identified the error:
I would compare the start and expected return times of the new request with those of assigned or in-progress bookings. I would also check the availability shown on the assignment page.
Solution implemented:
The assignment page lists available resources without overlapping bookings. When the assignment is submitted, the application checks the selected vehicle and assistant again within a database transaction.
The overlap check compares the existing start with the new expected return and the existing expected return with the new start. If a conflict is found, the application displays an error and does not save the assignment.
Result:
An overlapping assignment is rejected. The officer can select another available vehicle or assistant if one is available for the requested period.
8.3.4 Error 4 – Incorrect Trip Mileage
Module: Trip Management
Problem encountered:
Starting mileage below the vehicle's current recorded mileage, or ending mileage below the starting mileage, would produce inconsistent trip records.
How I identified the error:
I compared the mileage fields on the trip page with the vehicle's current mileage and the starting mileage stored for the trip.
Solution implemented:
The start action checks the entered mileage against the vehicle's recorded mileage. The completion action checks that ending mileage is at least the starting mileage.
'@,
@'
Result:
The application rejects mileage values that move backwards. On completion, it records the ending mileage and updates the vehicle's current mileage.
8.3.5 Error 5 – Incomplete Maintenance Record
Module: Maintenance
Problem encountered:
A maintenance entry may be missing its date, type or mileage. A next due value may also be invalid.
How I identified the error:
I would compare the maintenance form entries with the values accepted by the maintenance action. I would include a negative mileage and an invalid date in the test cases.
Solution implemented:
The maintenance action checks the vehicle selection, maintenance type, date and non-negative mileage. It also checks the optional next due date and mileage when they are supplied.
Result:
Invalid entries are returned to the maintenance page with a message. Valid entries can be stored with the vehicle's maintenance history.
'@,
@'
8.4 Regression Testing
After changing one part of the workflow, I would check the related pages using sample data.
1. Request submission and review
Create a request with a valid travel period. Check that it appears in request history. Approve another request and reject one with a reason. Check the displayed status for each.
2. Resource assignment
Assign an available vehicle and Transport Assistant to an approved request. Try another request for an overlapping period using the same resources. Check that the conflicting selection is unavailable or rejected.
3. Trip completion
Start an assigned trip using mileage at or above the current recorded value. Complete it with ending mileage at or above the starting value. Check the completed status and the vehicle mileage.
4. Maintenance records
Save a maintenance entry with a valid date and mileage. Check that the record appears in the maintenance list. Repeat with a negative mileage and check the validation message.
8.5 Summary
The main areas for debugging are the transitions between request review, assignment and trip completion. Checking the values at each stage helps keep the request status and vehicle records consistent.
The checks in this chapter are based on the implemented forms and processing logic. The suggested regression steps should be run with sample data and their actual results recorded before submission.
'@
)
$word = New-Object -ComObject Word.Application
$word.Visible = $false
$word.DisplayAlerts = 0
try {
    $doc = $word.Documents.Add()
    $doc.PageSetup.TopMargin = 72
    $doc.PageSetup.BottomMargin = 72
    $doc.PageSetup.LeftMargin = 72
    $doc.PageSetup.RightMargin = 72
    $selection = $word.Selection
    for ($i = 0; $i -lt $pages.Count; $i++) {
        if ($i -gt 0) { $selection.InsertBreak(7) }
        foreach ($line in ($pages[$i] -split "`r?`n")) {
            if ([string]::IsNullOrWhiteSpace($line)) { continue }
            $selection.Font.Name = 'Calibri'
            $selection.Font.Size = 11
            $selection.Font.Bold = 0
            $selection.ParagraphFormat.SpaceAfter = 8
            $selection.ParagraphFormat.LineSpacingRule = 0
            if ($line -match '^(Chapter 8|8\.[0-9]|[1-6]\. |Module:|Problem encountered:|How I identified the error:|Solution implemented:|Result:)') {
                $selection.Font.Bold = 1
                $selection.ParagraphFormat.SpaceAfter = 6
            }
            $selection.TypeText($line)
            $selection.TypeParagraph()
        }
    }
    $doc.SaveAs2((Join-Path $output 'Chapter8_Debugging_Vehicle_Transport.docx'), 16)
    $doc.ExportAsFixedFormat((Join-Path $output 'Chapter8_Debugging_Vehicle_Transport.pdf'), 17)
    $doc.Close()
} finally {
    $word.Quit()
}
