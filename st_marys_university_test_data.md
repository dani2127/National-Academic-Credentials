# St. Mary's University - End-to-End Test Data

This document provides realistic sample data for St. Mary's University (SMU) to help you test the end-to-end flow of the National Academic Credentials Verification System (NACVS).

## Step 1: Register the Institution (Super Admin Role)

Log in as a Super Admin (e.g., `admin@nacvs.gov.et` / `admin123456`) and navigate to **Administration > Institutions**. Click **Register HEI** and use the following data:

*   **Full Name:** St. Mary's University
*   **Short Name / Acronym:** SMU
*   **Type:** Private University
*   **MoE Registration #:** MOE/PR/SMU/1998 *(You can use any format, this is a placeholder)*
*   **Year Established:** 1998
*   **City:** Addis Ababa
*   **Region:** Addis Ababa
*   **Website:** https://www.smuc.edu.et
*   **Address:** Mexico Square, near Wabi Shebele Hotel, Addis Ababa

## Step 2: Create HEI Admin/Registrar User (Super Admin Role)

Still as a Super Admin, navigate to **Administration > Manage Users**. Click **+ Manage Users**, add a new user, and assign them the **HEI Registrar** role for St. Mary's University.

*   **Name:** SMU Registrar Office
*   **Email:** registrar@smuc.edu.et
*   **Password:** admin123456
*   **Role:** HEI Registrar
*   **Associated Institution:** St. Mary's University

## Step 3: Register a Graduate (HEI Registrar Role)

Log out of the Super Admin account and log in using the newly created SMU Registrar account (`registrar@smuc.edu.et` / `admin123456`). Navigate to **HEI Portal > Add Graduate** and use the following data:

### Personal Information:
*   **First Name:** Dawit
*   **Father's Name:** Alemayehu
*   **Grandfather's Name:** Tadesse
*   **Date of Birth:** 1999-05-20
*   **Gender:** Male
*   **Fayda National ID:** FID-887766
*   **Email:** dawit.alemayehu@example.com
*   **Phone:** +251 911 234 567

### Academic Information:
*   **Student ID Number:** SMU/18/0452
*   **Program Name:** Computer Science
*   **Field of Study:** Computer Science
*   **Degree Type:** Bachelor's Degree
*   **Graduation Year:** 2022
*   **CGPA:** 3.75
*   **Graduation Date:** 2022-07-28

## Step 4: Approve the Graduate (Ministry Admin Role)

Log out and log in as a Ministry Admin (e.g., `ministry@moe.gov.et` / `admin123456`). 
*   Navigate to **Ministry > Pending Approval**.
*   Find Dawit Alemayehu in the list.
*   Review the details and click **Approve** to make the credential active.

## Step 5: Verify the Credential (Public / Employer Role)

*   Copy the **Credential ID** generated for Dawit Alemayehu.
*   Log out completely.
*   Go to the public **Verify Credentials** page.
*   Enter the Credential ID and verify that Dawit's official digital certificate from St. Mary's University is displayed correctly.
