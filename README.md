# LAPS_WEB
Simple Web Gui for windows LAPS.

##  How to install:
1. Install ISE or Appache Server on a Server on youre Domain.
   Beware that this Software is only tested on Windows Server so please be careful when deploying on any other Server OS

   You can do this by usering this Powershell Command on your Domain Controller:

   ```
   Set-LapsADReadPasswordPermission -Identity 'OU=LapsTestOU,DC=laps,DC=com' -AllowedPrincipals @("laps.com\LapsAdmin1", "LapsAdmin2@laps.com")
   ```
   [See official Microsoft Docs](https://learn.microsoft.com/en-us/powershell/module/laps/set-lapsadreadpasswordpermission?view=windowsserver2025-ps)

   Make Sure that the user Service User that runs the ISE or Appache Website has the needed rights to read Passwords via LAPS commands.
   
   
3. Create a new folder on any Location at The Same Server on which you want to run the WEB GUI and specify the Folder as Website root at ISE or Appache config.
4. Create a new folder as C:\LAPS_BRidge and copy the laps_tool.exe file into that folder. Make sure that the ISE or Appache Service User that runs the Webserver has the needed rights to run that file.
5. Create a new SQL Database.
   
   Importand: Do not install an MSSQL Server on the same Server as your DC, this can couse problems with your Domain Controller!

6. On your SQL Server run the SQL Commands specified at the SQLcommand.txt file.

7. Create a new Service user that has the rights to provide LDAP Authentication. Specifie that Account in the config file. When you dont do that you are not able to login!

8. Start the Website and login with your Domain Account.

9. Navigate to the Setup page and configure the site as you need.

## How to Use the WEB Gui
When you start the Website you will see the login Page. 
Login with your credentials (username without domain name).

### Dashboard
Info Card: This is just an info Card that you can customice over the setup page.
Rechner suchen: here you can directly search for an Computer name and see details for that device.

The rest of the page just shows you some basic information about your LAPS enviorment.

### Computer
Here you can search for PCs over the OU's you have specified.

### Setup
Over this site you can customice nearly every information of the config file. Please be careful with this settings.
You can also see the content of the Audit Database for Audit purpose.

## Some Screenshots:
1. Login Page

2. Dashboard example

3. Computer example

4. Setup example



