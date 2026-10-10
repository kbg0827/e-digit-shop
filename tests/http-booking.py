import json, urllib.request, urllib.error
base='http://127.0.0.1:8765'
health=json.load(urllib.request.urlopen(base+'/api/health'))
assert health.get('database')=='edigit_isolated_test'
payload={'fullName':'TEST INVALID','phone':'+243000000000','subject':'Conseils Business','preferredDate':'2026-10-01','preferredTime':'14:30','preferredFormat':'En ligne','legalAccepted':True}
for change in [{'legalAccepted':False},{'preferredDate':'2026-02-30'},{'preferredTime':'25:61'},{'phone':'abc'}]:
 data={**payload,**change}
 req=urllib.request.Request(base+'/api/consultation/demande',data=json.dumps(data).encode(),headers={'Content-Type':'application/json','Origin':base})
 try:
  urllib.request.urlopen(req)
  raise AssertionError('Invalid submission accepted')
 except urllib.error.HTTPError as e:
  assert e.code==400,(e.code,e.read())
print('4 invalid consultation cases rejected (consent, date, time, phone).')
