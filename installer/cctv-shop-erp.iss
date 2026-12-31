#define MyAppName "CCTV Shop ERP"
#define MyAppVersion "1.1.0"
#define MyAppPublisher "CCTV Shop Management"

[Setup]
AppId={{8F9E5B2A-7A42-4B89-9E55-6D1C2B40F1A1}
AppName={#MyAppName}
AppVersion={#MyAppVersion}
AppPublisher={#MyAppPublisher}
DefaultDirName={localappdata}\CCTV Shop ERP
DefaultGroupName={#MyAppName}
DisableProgramGroupPage=yes
PrivilegesRequired=lowest
OutputDir=..\dist
OutputBaseFilename=CCTV-Shop-ERP-Setup
SetupIconFile=staging\app\public\favicon.ico
UninstallDisplayIcon={app}\scripts\favicon.ico
Compression=lzma2/fast
SolidCompression=yes
WizardStyle=modern
CloseApplications=yes

[Languages]
Name: "english"; MessagesFile: "compiler:Default.isl"

[Tasks]
Name: "desktopicon"; Description: "{cm:CreateDesktopIcon}"; GroupDescription: "{cm:AdditionalIcons}"

[Files]
Source: "staging\php\*"; DestDir: "{app}\php"; Flags: ignoreversion recursesubdirs createallsubdirs; Check: NeedsLocalRuntime
Source: "staging\scripts\*"; DestDir: "{app}\scripts"; Flags: ignoreversion recursesubdirs createallsubdirs
Source: "staging\app\*"; DestDir: "{app}\app"; Flags: ignoreversion recursesubdirs createallsubdirs; Excludes: ".env,database\database.sqlite,storage\logs\*.log,storage\app\server.json,storage\app\install-config.json"; Check: NeedsLocalRuntime

[Icons]
Name: "{group}\{#MyAppName}"; Filename: "wscript.exe"; Parameters: """{app}\scripts\Launch CCTV Shop ERP.vbs"""; IconFilename: "{app}\scripts\favicon.ico"; WorkingDir: "{app}\scripts"
Name: "{group}\Stop {#MyAppName} Server"; Filename: "wscript.exe"; Parameters: """{app}\scripts\Stop CCTV Shop ERP.vbs"""; WorkingDir: "{app}\scripts"; Check: NeedsLocalRuntime
Name: "{group}\{cm:UninstallProgram,{#MyAppName}}"; Filename: "{uninstallexe}"
Name: "{autodesktop}\{#MyAppName}"; Filename: "wscript.exe"; Parameters: """{app}\scripts\Launch CCTV Shop ERP.vbs"""; IconFilename: "{app}\scripts\favicon.ico"; WorkingDir: "{app}\scripts"; Tasks: desktopicon

[Run]
Filename: "powershell.exe"; Parameters: "{code:GetInitParameters}"; StatusMsg: "Initializing database and configuring CCTV Shop ERP..."; Flags: runhidden waituntilterminated
Filename: "wscript.exe"; Parameters: """{app}\scripts\Launch CCTV Shop ERP.vbs"""; Description: "{cm:LaunchProgram,{#MyAppName}}"; Flags: nowait postinstall skipifsilent

[UninstallRun]
Filename: "powershell.exe"; Parameters: "-NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File ""{app}\scripts\stop-erp.ps1"" -InstallDir ""{app}"""; Flags: runhidden waituntilterminated; RunOnceId: "StopCctvShopErp"

[Code]
var
  InstallModePage: TInputOptionWizardPage;
  DatabaseEnginePage: TInputOptionWizardPage;
  DbConnectionPage: TInputQueryWizardPage;
  ServerNetworkPage: TInputOptionWizardPage;
  ServerPortPage: TInputQueryWizardPage;
  ClientServerUrlPage: TInputQueryWizardPage;
  AdminPage: TInputQueryWizardPage;

function IsServerMode: Boolean;
begin
  Result := InstallModePage.SelectedValueIndex = 0;
end;

function IsClientUrlMode: Boolean;
begin
  Result := InstallModePage.SelectedValueIndex = 1;
end;

function IsClientDbMode: Boolean;
begin
  Result := InstallModePage.SelectedValueIndex = 2;
end;

function NeedsLocalRuntime: Boolean;
begin
  Result := not IsClientUrlMode;
end;

function UsesMysqlDatabase: Boolean;
begin
  Result := (IsServerMode and (DatabaseEnginePage.SelectedValueIndex = 1)) or IsClientDbMode;
end;

procedure InitializeWizard;
begin
  InstallModePage := CreateInputOptionPage(
    wpSelectTasks,
    'Installation Mode',
    'Choose how this computer will run CCTV Shop ERP',
    'Install as a Server on the main shop computer, or as a Client on staff computers for multi-user mode.',
    True,
    False
  );
  InstallModePage.Add('Server Installation (Host Database & Multi-User LAN Server)');
  InstallModePage.Add('Client Installation - Connect to Server App URL (Recommended Thin Client)');
  InstallModePage.Add('Client Installation - Local App Connected to Server MySQL/MariaDB');
  InstallModePage.SelectedValueIndex := 0;

  DatabaseEnginePage := CreateInputOptionPage(
    InstallModePage.ID,
    'Database Engine',
    'Choose the database backend for the Server',
    'SQLite works immediately with no external setup. Choose MySQL / MariaDB if you want a dedicated database server for remote database clients.',
    True,
    False
  );
  DatabaseEnginePage.Add('SQLite (Built-in database, zero setup)');
  DatabaseEnginePage.Add('MySQL / MariaDB Server');
  DatabaseEnginePage.SelectedValueIndex := 0;

  DbConnectionPage := CreateInputQueryPage(
    DatabaseEnginePage.ID,
    'MySQL / MariaDB Connection',
    'Enter the central MySQL or MariaDB server details',
    'Ensure the MySQL/MariaDB server is running and accepts connections from this computer.'
  );
  DbConnectionPage.Add('Database Host / Server IP:', False);
  DbConnectionPage.Add('Port:', False);
  DbConnectionPage.Add('Database Name:', False);
  DbConnectionPage.Add('Username:', False);
  DbConnectionPage.Add('Password:', True);

  DbConnectionPage.Values[0] := '127.0.0.1';
  DbConnectionPage.Values[1] := '3306';
  DbConnectionPage.Values[2] := 'cctv_shop_erp';
  DbConnectionPage.Values[3] := 'root';
  DbConnectionPage.Values[4] := '';

  ServerNetworkPage := CreateInputOptionPage(
    DbConnectionPage.ID,
    'Server Network Access',
    'Choose whether other computers on your LAN can connect',
    'LAN Multi-User Mode listens on all network interfaces (0.0.0.0) so Client PCs can connect over your local network.',
    True,
    False
  );
  ServerNetworkPage.Add('LAN Multi-User Mode (Allow client PCs on your network to connect)');
  ServerNetworkPage.Add('Local Only (This computer only - 127.0.0.1)');
  ServerNetworkPage.SelectedValueIndex := 0;

  ServerPortPage := CreateInputQueryPage(
    ServerNetworkPage.ID,
    'Server Port',
    'Configure the HTTP port for CCTV Shop ERP Server',
    'Default is 8000. Client PCs will connect to http://<Server-IP>:<Port>.'
  );
  ServerPortPage.Add('Listen Port:', False);
  ServerPortPage.Values[0] := '8000';

  ClientServerUrlPage := CreateInputQueryPage(
    ServerPortPage.ID,
    'Connect to Server',
    'Enter the address of the CCTV Shop ERP Server PC',
    'Find the Server IP or LAN URL under Administration -> Backup & Restore on the Server PC.'
  );
  ClientServerUrlPage.Add('Server IP Address or Hostname:', False);
  ClientServerUrlPage.Add('Server Port:', False);
  ClientServerUrlPage.Values[0] := '192.168.1.100';
  ClientServerUrlPage.Values[1] := '8000';

  AdminPage := CreateInputQueryPage(
    ClientServerUrlPage.ID,
    'Administrator Account Setup',
    'Create the initial Administrator login for CCTV Shop ERP',
    'Enter the details for the shop administrator account. Existing accounts are preserved on upgrade.'
  );
  AdminPage.Add('Administrator Name:', False);
  AdminPage.Add('Administrator Email:', False);
  AdminPage.Add('Administrator Password:', True);

  AdminPage.Values[0] := 'Administrator';
  AdminPage.Values[1] := 'admin@cctvshop.local';
  AdminPage.Values[2] := 'Admin@1234';
end;

function ShouldSkipPage(PageID: Integer): Boolean;
begin
  Result := False;

  if PageID = DatabaseEnginePage.ID then
    Result := not IsServerMode
  else if PageID = DbConnectionPage.ID then
    Result := not UsesMysqlDatabase
  else if PageID = ServerNetworkPage.ID then
    Result := not IsServerMode
  else if PageID = ServerPortPage.ID then
    Result := not IsServerMode
  else if PageID = ClientServerUrlPage.ID then
    Result := not IsClientUrlMode
  else if PageID = AdminPage.ID then
    Result := not IsServerMode;
end;

function IsValidPort(const S: String): Boolean;
var
  P: Integer;
begin
  P := StrToIntDef(Trim(S), 0);
  Result := (P >= 1) and (P <= 65535);
end;

function NextButtonClick(CurPageID: Integer): Boolean;
begin
  Result := True;

  if CurPageID = InstallModePage.ID then
  begin
    if IsClientDbMode and (Trim(DbConnectionPage.Values[0]) = '127.0.0.1') then
      DbConnectionPage.Values[0] := '192.168.1.100'
    else if IsServerMode and (Trim(DbConnectionPage.Values[0]) = '192.168.1.100') then
      DbConnectionPage.Values[0] := '127.0.0.1';
  end
  else if CurPageID = DbConnectionPage.ID then
  begin
    if Trim(DbConnectionPage.Values[0]) = '' then
    begin
      MsgBox('Please enter the database host or server IP.', mbError, MB_OK);
      Result := False;
      Exit;
    end;
    if not IsValidPort(DbConnectionPage.Values[1]) then
    begin
      MsgBox('Please enter a valid database port (1 - 65535).', mbError, MB_OK);
      Result := False;
      Exit;
    end;
    if Trim(DbConnectionPage.Values[2]) = '' then
    begin
      MsgBox('Please enter the database name.', mbError, MB_OK);
      Result := False;
      Exit;
    end;
    if Trim(DbConnectionPage.Values[3]) = '' then
    begin
      MsgBox('Please enter the database username.', mbError, MB_OK);
      Result := False;
      Exit;
    end;
  end
  else if CurPageID = ServerPortPage.ID then
  begin
    if not IsValidPort(ServerPortPage.Values[0]) then
    begin
      MsgBox('Please enter a valid server port (1 - 65535).', mbError, MB_OK);
      Result := False;
      Exit;
    end;
  end
  else if CurPageID = ClientServerUrlPage.ID then
  begin
    if Trim(ClientServerUrlPage.Values[0]) = '' then
    begin
      MsgBox('Please enter the Server IP address or hostname.', mbError, MB_OK);
      Result := False;
      Exit;
    end;
    if not IsValidPort(ClientServerUrlPage.Values[1]) then
    begin
      MsgBox('Please enter a valid server port (1 - 65535).', mbError, MB_OK);
      Result := False;
      Exit;
    end;
  end
  else if CurPageID = AdminPage.ID then
  begin
    if Trim(AdminPage.Values[1]) = '' then
    begin
      MsgBox('Please enter an administrator email address.', mbError, MB_OK);
      Result := False;
      Exit;
    end;
    if Length(AdminPage.Values[2]) < 8 then
    begin
      MsgBox('Please enter an administrator password of at least 8 characters.', mbError, MB_OK);
      Result := False;
      Exit;
    end;
  end;
end;

function EscapePowerShellArg(const S: String): String;
begin
  Result := S;
  StringChangeEx(Result, '"', '\"', True);
end;

function GetInitParameters(Param: String): String;
var
  ModeStr, DbConn, DbHost, DbPort, DbName, DbUser, DbPass: String;
  BindHost, PortStr, ServerHost, FirewallStr: String;
  AdminName, AdminEmail, AdminPassword: String;
begin
  if WizardSilent then
  begin
    ModeStr := 'server';
    DbConn := 'sqlite';
    DbHost := '127.0.0.1';
    DbPort := '3306';
    DbName := 'cctv_shop_erp';
    DbUser := 'root';
    DbPass := '';
    BindHost := '0.0.0.0';
    PortStr := '8000';
    ServerHost := '127.0.0.1';
    FirewallStr := '1';
    AdminName := 'Administrator';
    AdminEmail := 'admin@cctvshop.local';
    AdminPassword := 'Admin@1234';
  end
  else
  begin
    if IsClientUrlMode then
      ModeStr := 'client-url'
    else if IsClientDbMode then
      ModeStr := 'client-db'
    else
      ModeStr := 'server';

    if UsesMysqlDatabase then
      DbConn := 'mysql'
    else
      DbConn := 'sqlite';

    DbHost := Trim(DbConnectionPage.Values[0]);
    DbPort := Trim(DbConnectionPage.Values[1]);
    DbName := Trim(DbConnectionPage.Values[2]);
    DbUser := Trim(DbConnectionPage.Values[3]);
    DbPass := DbConnectionPage.Values[4];

    if IsServerMode then
    begin
      if ServerNetworkPage.SelectedValueIndex = 0 then
        BindHost := '0.0.0.0'
      else
        BindHost := '127.0.0.1';
      PortStr := Trim(ServerPortPage.Values[0]);
      ServerHost := '127.0.0.1';
      FirewallStr := '1';
    end
    else if IsClientUrlMode then
    begin
      BindHost := '127.0.0.1';
      ServerHost := Trim(ClientServerUrlPage.Values[0]);
      PortStr := Trim(ClientServerUrlPage.Values[1]);
      FirewallStr := '0';
    end
    else
    begin
      BindHost := '127.0.0.1';
      PortStr := '8000';
      ServerHost := '127.0.0.1';
      FirewallStr := '0';
    end;

    AdminName := Trim(AdminPage.Values[0]);
    if AdminName = '' then
      AdminName := 'Administrator';
    AdminEmail := Trim(AdminPage.Values[1]);
    AdminPassword := AdminPage.Values[2];
  end;

  Result := '-NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File "' +
    ExpandConstant('{app}\scripts\init-app.ps1') +
    '" -InstallDir "' + ExpandConstant('{app}') +
    '" -InstallMode "' + EscapePowerShellArg(ModeStr) +
    '" -DbConnection "' + EscapePowerShellArg(DbConn) +
    '" -DbHost "' + EscapePowerShellArg(DbHost) +
    '" -DbPort "' + EscapePowerShellArg(DbPort) +
    '" -DbDatabase "' + EscapePowerShellArg(DbName) +
    '" -DbUsername "' + EscapePowerShellArg(DbUser) +
    '" -DbPassword "' + EscapePowerShellArg(DbPass) +
    '" -BindHost "' + EscapePowerShellArg(BindHost) +
    '" -Port ' + PortStr +
    ' -ServerHost "' + EscapePowerShellArg(ServerHost) +
    '" -ConfigureFirewall "' + FirewallStr +
    '" -AdminName "' + EscapePowerShellArg(AdminName) +
    '" -AdminEmail "' + EscapePowerShellArg(AdminEmail) +
    '" -AdminPassword "' + EscapePowerShellArg(AdminPassword) + '"';
end;
