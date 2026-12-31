Set fso = CreateObject("Scripting.FileSystemObject")
scriptDir = fso.GetParentFolderName(WScript.ScriptFullName)
installDir = fso.GetParentFolderName(scriptDir)
psScript = scriptDir & "\launch-erp.ps1"

Set shell = CreateObject("WScript.Shell")
cmd = "powershell.exe -NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File """ & psScript & """ -InstallDir """ & installDir & """"
shell.Run cmd, 0, False
