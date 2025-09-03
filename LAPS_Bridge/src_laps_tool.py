import argparse
import json
import subprocess
import sys

def run_powershell(cmd):
    full_cmd = ["powershell", "-NoProfile", "-Command", cmd]
    result = subprocess.run(full_cmd, capture_output=True, text=True)
    if result.returncode != 0:
        print(f"Fehler: {result.stderr}", file=sys.stderr)
    return result.stdout.strip()

def list_computers(ou_dn):
    ps = fr'''
    $comps = Get-ADComputer -SearchBase "{ou_dn}" -Filter * | Select-Object -ExpandProperty Name
    $output = @()
    foreach ($c in $comps) {{
        $laps = Get-LapsADPassword -Identity $c -AsPlainText -ErrorAction SilentlyContinue
        $status = if ($laps -and $laps.ExpirationTimestamp) {{ "OK" }} else {{ "Kein Passwort" }}
        $expiry = if ($laps -and $laps.ExpirationTimestamp) {{ $laps.ExpirationTimestamp.ToString("yyyy-MM-dd HH:mm:ss") }} else {{ "" }}
        $output += [PSCustomObject]@{{
            Computer = $c
            Expiry   = $expiry
            Status   = $status
        }}
    }}
    $output | ConvertTo-Json -Depth 3
    '''
    return json.loads(run_powershell(ps))

def computer_details(name):
    ps = fr'''
    $laps = Get-LapsADPassword -Identity "{name}" -AsPlainText -ErrorAction SilentlyContinue
    if ($laps) {{
        [PSCustomObject]@{{
            Computer = "{name}"
            Expiry   = $laps.ExpirationTimestamp.ToString("yyyy-MM-dd HH:mm:ss")
            Status   = "OK"
            Password = $laps.Password
        }} | ConvertTo-Json -Depth 3
    }} else {{
        [PSCustomObject]@{{
            Computer = "{name}"
            Expiry   = ""
            Status   = "Kein Passwort"
            Password = ""
        }} | ConvertTo-Json -Depth 3
    }}
    '''
    return json.loads(run_powershell(ps))

if __name__ == "__main__":
    parser = argparse.ArgumentParser()
    parser.add_argument("--list", type=str, help="Liste aller Computer in der angegebenen OU")
    parser.add_argument("--details", type=str, help="Details zu einem Computer")
    args = parser.parse_args()

    if args.list:
        print(json.dumps(list_computers(args.list)))
    elif args.details:
        print(json.dumps(computer_details(args.details)))
