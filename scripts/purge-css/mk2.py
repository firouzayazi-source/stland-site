import re,os,posixpath,json,shutil
T='/wp-content/themes/bakala/'; W='/wp-content/plugins/woocommerce/assets/css/'
spec=[('out_d','plus-rtl.min.css','d-plus-rtl.min.css',T+'assets/css/'),('out_d','bootstrap.min.css','d-bootstrap.min.css',T+'assets/css/'),('out_d','all.min.css','d-all.min.css',T+'assets/css/'),
('out_m','plus-rtl.min.css','m-plus-rtl.min.css',T+'assets-mobile/css/'),('out_m','bootstrap.min.css','m-bootstrap.min.css',T+'assets-mobile/css/'),('out_m','all.min.css','m-all.min.css',T+'assets-mobile/css/'),('out_m','mobile-filters.css','m-mobile-filters.css',T+'assets-mobile/css/'),
('out_d','woocommerce-rtl.css','woocommerce-rtl.css',W),('out_d','woocommerce-layout-rtl.css','woocommerce-layout-rtl.css',W),('out_d','woocommerce-smallscreen-rtl.css','woocommerce-smallscreen-rtl.css',W)]
shutil.rmtree('final',ignore_errors=True);os.makedirs('final')
def fix(m,b):
    u=m.group(2)
    if re.match(r'(data:|https?:|//|/|#)',u):return m.group(0)
    return 'url('+m.group(1)+posixpath.normpath(posixpath.join(b,u))+m.group(1)+')'
t=0
for d,n,o,b in spec:
    s=open(d+'/'+n).read();s=re.sub(r'url\((["\']?)([^)"\']+)\1\)',lambda m:fix(m,b),s);open('final/'+o,'w').write(s);t+=len(s)
print('total',t)
