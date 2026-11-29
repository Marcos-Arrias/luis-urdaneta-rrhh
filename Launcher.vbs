Set WshShell = CreateObject("WScript.Shell")
Set fso = CreateObject("Scripting.FileSystemObject")

Function ProcesoActivo(nombreProceso)
    On Error Resume Next
    Dim objWMIService, colProcesses
    Set objWMIService = GetObject("winmgmts:\\.\root\cimv2")
    Set colProcesses = objWMIService.ExecQuery("Select * from Win32_Process Where Name = '" & nombreProceso & "'")
    If Err.Number = 0 Then
        ProcesoActivo = (colProcesses.Count > 0)
    Else
        ProcesoActivo = False
        Err.Clear
    End If
    On Error GoTo 0
End Function

scriptFolder = fso.GetParentFolderName(WScript.ScriptFullName)
httpdPath  = "C:\xampp\apache\bin\httpd.exe"
mysqldPath = "C:\xampp\mysql\bin\mysqld.exe"

If Not fso.FileExists(httpdPath) Or Not fso.FileExists(mysqldPath) Then
    MsgBox "No se encontró XAMPP en C:\xampp\. Inicia Apache y MySQL manualmente desde el Panel de Control de XAMPP.", vbExclamation, "Portal RRHH - U.E.N Luis Urdaneta"
    WScript.Quit 1
End If

inicioNuevo = False

If Not ProcesoActivo("httpd.exe") Then
    WshShell.Run """" & httpdPath & """", 0, False
    inicioNuevo = True
End If

If Not ProcesoActivo("mysqld.exe") Then
    WshShell.Run """" & mysqldPath & """", 0, False
    inicioNuevo = True
End If

' Esperar a que Apache y MySQL terminen de levantar puertos antes de abrir el navegador
If inicioNuevo Then
    WScript.Sleep 3000
End If

WshShell.Run """" & scriptFolder & "\index.html""", 1, False