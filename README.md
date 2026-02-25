# Orca QR Contacts (REDCap External Module)

REDCap External Module that generates customized QR codes for quickly adding Contacts into your phone (Android/iOS).

These QR Codes are built using record data in a project and saved to a PDF using one of the provided label templates.

## Technical Requirements

- REDCap
   - Framework Version: 16
   - Minimum: v14.6.4
   - Latest: v16.1.0
- PHP
   - Minimum: Module scan tests compatibility v8.1+
   - Latest: v8.3.29

## Getting Started

### Enabling the Module

All you need to do is enable the module on the project, and then the remainder of the work is done on the module's project link.

![Project Link](assets/orca_qr_contacts_1.png)

### Configuring the Module

Once you get to the module page, you'll see a 3-step configuration section.

![Project Link](assets/orca_qr_contacts_2.png)

#### Select a Label Template

To render these QR codes to PDF, you must select a label template.

We currently only support 3 label templates, as they were what we had access to at the time.

- Avery 1"x2 5/8" (#8160)
- Avery 2"x3" (#82822)
- Spartan Industrial 2"x3"

All options should be readily available through online shopping platforms like Amazon.

> Unfortunately, due to the nuances of PDF printing, and the lack of having physical label stock on-hand for other templates, we won't be able to easily add more templates in the future. If you're so inclined, you may review our implementation code and replicate the process if there's a specific template you want to use.

#### Build your Contact Information

To align with the vCard 3.0 specification for creating contacts in iOS & Android devices, and to keep the implementation simple, the following subset of attributes is available for use:

- `FN`
  - Full Name
  - **\*Required\***
- `ORG`
  - Organization
- `TITLE`
  - Job Title
- `TEL`
  - Phone Number
  - Can have one of each of the following:
    - Work
    - Mobile
    - Home
- `EMAIL`
  - Email Address
  - Can have one of each of the following:
    - Work
    - Home
- `URL`
  - Website URL
  - Can have one of each of the following (not seen in the standard Android Contacts app):
    - Work
    - Home

To enable one or more of these attributes for use in your QR codes, simply toggle them on in the "Enabled" column and then select an appropriate project field that maps to each.

The Project Field dropdowns only contain certain field types, to help reduce the list.

- Text
  - **NOTE:** If `@CALCTEXT` or other calculation-based Action Tags are used, the **saved value** will always be used.
- Multiple Choice
  - Drop-down List
  - Radio Buttons
- Calculated Field
  - **NOTE:** The saved value will always be used.
- Dynamic SQL
  - **NOTE:** The saved value will always be used.

> Other field types were excluded as it would be unlikely for them to contain data compatible with these attributes.

#### Tracking Last Processed Date/Time

![Project Link](assets/orca_qr_contacts_7.png)

If specified, every time the `Download PDF` action is taken, records will only be included if their value in the selected date field is blank.

When the process is complete, the current date/time will be saved to that field.

If, for any reason, you want to bypass that filter logic and create a PDF of all records in the project, you can click the "Bypass Date Filter" option.

![Project Link](assets/orca_qr_contacts_6.png)

## Generating Your QR Codes

Once configuration is complete and saved, you have 2 methods of rendering QR Codes

![Project Link](assets/orca_qr_contacts_3.png)

### Preview QR Code

As you would expect, this is a quick way to test your configuration to see how it would render, before running the full process against project data.  QR Codes with too much data can become unreliable, so this preview can be useful in fine-tuning your configuration to ensure these QR codes remain reliable.

When you click the button, a dialog will appear where you can provide some test data for each configured attribute, and then generate a QR Code based on that data.

![Project Link](assets/orca_qr_contacts_4.png)

![Project Link](assets/orca_qr_contacts_5.png)

### Download PDF

Output QR Code images to PDF, using the selected fields and label template.

> **NOTE:** A new browser tab will open and the download should start automatically.

 

>  
> 
>  
> 
>  
> 
>  
> 
>  
> 
>  
> 
>  