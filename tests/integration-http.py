#!/usr/bin/env python3
"""Uji CRUD dan analytics pada instalasi uji. Tidak untuk server/data produksi."""
import base64
import http.cookiejar
import io
import json
import os
import re
import sys
import urllib.error
import urllib.parse
import urllib.request
import uuid
import zipfile

if os.environ.get('SAIMED_TEST_CONFIRM') != 'STAGING_ONLY':
    sys.exit('Tes menulis dan menghapus data, serta membuat event analytics. Set SAIMED_TEST_CONFIRM=STAGING_ONLY hanya untuk staging.')
base = os.environ.get('SAIMED_TEST_BASE_URL', '').rstrip('/') + '/'
username = os.environ.get('SAIMED_TEST_USERNAME')
password = os.environ.get('SAIMED_TEST_PASSWORD')
if not base.startswith(('http://', 'https://')) or not username or not password:
    sys.exit('Atur SAIMED_TEST_BASE_URL, SAIMED_TEST_USERNAME dan SAIMED_TEST_PASSWORD di environment privat.')
client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def request(path, data=None, headers=None):
    try:
        with client.open(urllib.request.Request(base + path, data, headers or {}), timeout=15) as response:
            return response.status, response.read()
    except urllib.error.HTTPError as error:
        return error.code, error.read()
def form(fields):
    return request('?page=admin&tab=links', urllib.parse.urlencode(fields).encode())
def upload(fields, image=None):
    boundary = '----saimed' + uuid.uuid4().hex
    data = bytearray()
    for key, value in fields.items():
        data.extend(f'--{boundary}\r\nContent-Disposition: form-data; name="{key}"\r\n\r\n{value}\r\n'.encode())
    if image is not None:
        data.extend(f'--{boundary}\r\nContent-Disposition: form-data; name="icon_file"; filename="logo.png"\r\nContent-Type: image/png\r\n\r\n'.encode() + image + b'\r\n')
    data.extend(f'--{boundary}--\r\n'.encode())
    return request('?page=admin&tab=links', bytes(data), {'Content-Type': 'multipart/form-data; boundary=' + boundary})
def token(html, name='_token'):
    match = re.search(rb'name="' + name.encode() + rb'" value="([^"]+)"', html)
    assert match, 'Token tidak ditemukan'
    return match.group(1).decode()
def row_for(html, title):
    return next((row for row in html.split(b'<tr>') if b'data-title="' + title.encode() + b'"' in row), b'')

status, page = request('?page=admin')
assert status == 200 and b'Login Admin' in page, 'Halaman login tidak tersedia'
status, page = form({'action': 'local-login', '_token': token(page), 'username': username, 'password': password})
assert status == 200 and b'dash-sidebar' in page, 'Login gagal; periksa konfigurasi'
title = 'Uji-SAIMED-' + uuid.uuid4().hex[:12]
logo = base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+l1eQAAAAASUVORK5CYII=')
link_id = None
try:
    status, page = request('?page=admin&tab=links')
    assert status == 200
    status, page = upload({'action':'add', '_token':token(page), 'title':title, 'url':'https://example.com/uji'}, logo)
    assert status == 200 and b'Tautan berhasil disimpan' in page
    row = row_for(page, title)
    id_match = re.search(rb'data-id="(\d+)"', row)
    icon_match = re.search(rb'api=icon&amp;file=(u[a-f0-9]{24}\.png)', row)
    assert id_match and icon_match, 'Tautan atau logo tidak ditemukan'
    link_id = id_match.group(1).decode()
    icon_name = icon_match.group(1).decode()
    status, content = request('?api=icon&file=' + icon_name)
    assert status == 200 and content == logo
    edited = title + '-edit'
    status, page = upload({'action':'save','_token':token(page),'id':link_id,'title':edited,'url':'https://example.com/edit','sort_order':'1','order_version':token(page,'order_version'),'is_active':'on','featured':'on'})
    assert status == 200 and b'Tautan berhasil disimpan' in page and row_for(page, edited)
    status, content = request('?api=track', json.dumps({'eventType':'view', 'visitorId':title}).encode(), {'Content-Type':'application/json'})
    assert status == 200 and json.loads(content)['tracked']
    status, csv = request('?page=admin&export=csv')
    assert status == 200 and b'Landing Page' in csv
    status, xlsx = request('?page=admin&export=xlsx')
    assert status == 200 and b'Landing Page' in zipfile.ZipFile(io.BytesIO(xlsx)).read('xl/worksheets/sheet1.xml')
    print('Login, tambah/edit, logo, analytics, CSV dan Excel berhasil.')
finally:
    if link_id:
        status, page = request('?page=admin&tab=links')
        if status == 200 and b'name="_token"' in page:
            status, page = form({'action':'delete', '_token':token(page), 'id':link_id})
            if status != 200 or b'Tautan berhasil dihapus' not in page:
                print('Peringatan: hapus tautan uji secara manual:', title, file=sys.stderr)
            else:
                print('Tautan uji dihapus; event analytics uji tetap tersimpan.')
