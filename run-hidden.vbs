' Menjalankan server launcher (php -S) tanpa jendela, di 127.0.0.1:8765.
' Argumen 1 = path php.exe
Option Explicit
Dim sh, fso, dir, php, cmd
Set sh  = CreateObject("WScript.Shell")
Set fso = CreateObject("Scripting.FileSystemObject")

dir = fso.GetParentFolderName(WScript.ScriptFullName)
If WScript.Arguments.Count > 0 Then
    php = WScript.Arguments(0)
Else
    php = "C:\php\php.exe"
End If

sh.CurrentDirectory = dir
cmd = """" & php & """ -S 127.0.0.1:8765 -t """ & dir & "\public"""
sh.Run cmd, 0, False
