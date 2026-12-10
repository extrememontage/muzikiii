#!/usr/bin/env python3
"""A tiny stand-in for Safaricom Daraja, for testing only. Python 3, no packages.
   python3 scripts/mock-daraja.py 9099 /path/to/requests.log
Behaviour: valid requests succeed; BusinessShortCode 999999 answers with Daraja's "Invalid CallBackURL" error; consumer key "badkey" gets no token."""
import base64, json, sys
from http.server import BaseHTTPRequestHandler, HTTPServer

LOG = sys.argv[2] if len(sys.argv) > 2 else '/dev/null'

class H(BaseHTTPRequestHandler):
    def log_message(self, *a): pass
    def send(self, code, obj):
        b = json.dumps(obj).encode(); self.send_response(code); self.send_header('Content-Type', 'application/json'); self.send_header('Content-Length', str(len(b))); self.end_headers(); self.wfile.write(b)
    def do_GET(self):
        if self.path.startswith('/oauth/v1/generate'):
            auth = self.headers.get('Authorization', '')
            try: user = base64.b64decode(auth.split(' ', 1)[1]).decode().split(':')[0]
            except Exception: user = ''
            if user == 'badkey' or not user: return self.send(400, {'errorCode': '400.008.01', 'errorMessage': 'Invalid Authentication passed'})
            return self.send(200, {'access_token': 'mock-token', 'expires_in': '3599'})
        self.send(404, {})
    def do_POST(self):
        body = json.loads(self.rfile.read(int(self.headers.get('Content-Length', 0))) or b'{}')
        with open(LOG, 'a') as f: f.write(json.dumps({'path': self.path, 'auth': self.headers.get('Authorization'), 'body': body}) + '\n')
        if self.headers.get('Authorization') != 'Bearer mock-token': return self.send(401, {'errorCode': '404.001.03', 'errorMessage': 'Invalid Access Token'})
        if self.path == '/mpesa/stkpush/v1/processrequest':
            if body.get('BusinessShortCode') == '999999': return self.send(400, {'requestId': 'x', 'errorCode': '400.002.02', 'errorMessage': 'Bad Request - Invalid CallBackURL'})
            need = ['BusinessShortCode', 'Password', 'Timestamp', 'TransactionType', 'Amount', 'PartyA', 'PartyB', 'PhoneNumber', 'CallBackURL', 'AccountReference', 'TransactionDesc']
            miss = [k for k in need if k not in body]
            if miss: return self.send(400, {'errorCode': '400.002.02', 'errorMessage': 'Bad Request - Missing ' + ','.join(miss)})
            return self.send(200, {'MerchantRequestID': 'mock-merchant-1', 'CheckoutRequestID': 'ws_CO_MOCK_%s' % body['AccountReference'], 'ResponseCode': '0', 'ResponseDescription': 'Success. Request accepted for processing', 'CustomerMessage': 'Success. Request accepted for processing'})
        if self.path == '/mpesa/stkpushquery/v1/query':
            return self.send(200, {'ResponseCode': '0', 'ResultCode': '1037', 'ResultDesc': 'DS timeout user cannot be reached'})
        self.send(404, {})

HTTPServer(('127.0.0.1', int(sys.argv[1]) if len(sys.argv) > 1 else 9099), H).serve_forever()
