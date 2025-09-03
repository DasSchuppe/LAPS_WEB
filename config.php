<?php
return [
    'ldap' => [
        'host'       => 'DC.CONTOSO.DE',  // Hostname or FQDN
        'method'       => 'ldap',         // 'ldap', 'ldaps' oder 'tls'
        'user_base_dn'     => '',         // OU of the User Accounts that should have rights to login
        'service_user' => 'SVC_LDAP_AUTHENTICATION', // Service-Account for LDAP Authentication 
        'service_pass' => 'DEFAULTPW',  // Passwort Service-Account for LDAP Authentication
    ],
    'computer_ou'     => [
            'KritClients'       => '', // OU Name and Pfad. Remember, the name you choose here will be shown in the WEB GUI
            'StdClients'       => '',  // This Settings can be eddited inside the Setup Page
            'TestClients'  => '',
    ],
    'laps_tool_path' => __DIR__ . 'C:\\LAPS_Bridge\\laps_tool.exe', // Path To the Python LAPS_Bridge
    'logo_path' => 'img/logo.png', // Path to the Website Logo
    'audit_db' => [
        'host' => 'SQL.CONTOSO.DE,1433', //Host of the MSSQL Database can be placed as Instance name as well like "SQL.CONTOSO.DE/AUDIT_DB"
        'dbname' => 'LapsWebAudit',
        'user' => 'laps_audit',
        'pass' => 'DEFAULTPW',
    ]
];
