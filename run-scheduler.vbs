
Set WshShell = CreateObject("WScript.Shell")

WshShell.CurrentDirectory = "C:\Users\User\wms-app"

WshShell.Run """C:\xampp\php\php.exe"" artisan schedule:run", 0, True

Set WshShell = Nothing
