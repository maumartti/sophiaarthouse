"""Generate static localized pages and search metadata. No runtime translation."""
import copy, json, re
from pathlib import Path
from lxml import html, etree
from xml.etree import ElementTree as ET

def generate_locales(base, out, pages, data, langs, domain, articles, seo):
    codes=list(langs)
    def rows(file):
        result={}
        for n,line in enumerate((base/file).read_text().splitlines(),1):
            if not line.strip(): continue
            cells=line.split('|')
            if len(cells)!=6: raise ValueError(f'{file}:{n}: {len(cells)} fields')
            result[cells[0]]=dict(zip(codes[1:],cells[1:]))
        return result
    words=rows('translations.tsv')|rows('article_locales.tsv')|rows('info_locales.tsv')
    categories=rows('category_locales.tsv')
    products=rows('product_locales.tsv')
    cats={c['slug']:c for c in data['categories']}
    prods={p['slug']:p for p in data['products']}
    arts={a['slug']:a for a in articles}
    templates={path:(out/path/'index.html').read_text() for path in pages}
    info_paths={'about','artists','faq','shipping-returns','contact','privacy','terms'}
    def route(path,lang):
        return ('/'+lang if lang!='en' else '')+('/'+path.strip('/')+'/' if path.strip('/') else '/')
    def absolute(path,lang):return domain+route(path,lang)
    def tr(s,lang):
        if lang=='en': return s
        key=s.strip()
        if not key:return s
        v=words.get(key)
        if not v:
            v=next((v for k,v in words.items() if k.casefold()==key.casefold()),None)
        if v:return s[:len(s)-len(s.lstrip())]+v[lang]+s[len(s.rstrip()):]
        for p in prods.values():
            if key==p['description']:return products[p['slug']][lang]
            if key.startswith(p['description']+' '):return products[p['slug']][lang]+' '+tr(key[len(p['description']):].strip(),lang)
        if key.endswith(' art print'):return tr(key[:-10],lang)+' · '+tr('art print',lang)
        if key.endswith(' · Art print'):return tr(key[:-12],lang)+' · '+tr('art print',lang)
        if re.match(r'^\d+ (works|artworks)$',key):
            n,word=key.split(' ',1);return n+' '+tr(word,lang)
        if key.startswith('From $'):return tr('From',lang)+' '+key[5:]
        if ' inches' in key:return key.replace(' inches',' '+tr('inches',lang))
        for prefix in ('View ','Save '):
            if key.startswith(prefix):return tr(prefix.strip(),lang)+' '+key[len(prefix):]
        if ' — ' in key and key.endswith(' artwork'):
            a,b=key.rsplit(' — ',1);return a+' — '+tr(b[:-8],lang)+' · '+tr('artwork',lang)
        return s
    def cls(root,name):return root.xpath(f"//*[contains(concat(' ',normalize-space(@class),' '),' {name} ')]")
    def set_text(el,s):
        for child in list(el):el.remove(child)
        el.text=s
    def append(parent,tag,attrs=None,value=None):
        el=etree.SubElement(parent,tag,attrs or {})
        if value is not None:el.text=value
        return el
    def loc_cat(slug,lang):
        c=cats[slug]; return tr(c['name'],lang),categories[slug].get(lang,c['description'])
    def meta_for(path,m,lang):
        if lang=='en':return m['title'],m['description']
        if path.startswith('collections/'):
            return loc_cat(path.split('/')[-1],lang)
        if path.startswith('art/'):
            p=prods[path.split('/')[-1]]
            return (tr(p['name'],lang) if p.get('format')=='digital-preview' else p['name']+' — '+tr(p['style'],lang)+' · '+tr('art print',lang)),products[p['slug']][lang]
        if path.startswith('journal/'):
            a=arts[path.split('/')[-1]]
            return tr(a['title'],lang),tr(a['desc'],lang)
        if path in info_paths:
            return words[path][lang],words[path+'-desc'][lang]
        title=tr(m['title'],lang)
        desc=tr(m['description'],lang)
        if desc==m['description']:
            desc={
                '':tr('Explore vintage botanical prints of flowers, ferns, palms and herbs at Sophia Art House. Discover antique-inspired wall art and other curated art collections.',lang),
                'collections':tr('Explore art collections, each with its own visual language and inspiration.',lang),
                'journal':tr('Ideas for living with art, creating thoughtful spaces and discovering visual styles.',lang),
                'search':tr('Find artwork by name, style, palette or subject.',lang),
                'favorites':tr('Your personal collection of favorite pieces, saved on this device.',lang),
                'cart':tr('Review your selected artwork and print sizes.',lang),
                'checkout':tr('This is a storefront demonstration. No orders or payments will be submitted.',lang)
            }.get(path,desc)
        return title,desc
    def local_content(root,path,lang,title,desc):
        if lang=='en':return
        if path.startswith('collections/'):
            slug=path.split('/')[-1]
            hero=cls(root,'category-hero')[0]
            set_text(hero.xpath('.//div[1]/p[2]')[0],desc.split('. ')[0]+'.')
            prose=cls(cls(root,'editorial-category')[0],'prose')[0]
            for child in list(prose):
                if child.tag=='h2':set_text(child,title)
                elif child.tag=='p' and not child.xpath('.//a'):prose.remove(child)
                elif 'editorial-tip' in child.get('class',''):prose.remove(child)
            p=etree.Element('p');p.text=desc;prose.insert(1,p)
        if path in info_paths:
            intro=cls(root,'page-intro')[0]
            set_text(intro.xpath('./h1')[0],title)
            set_text(intro.xpath('./p')[0],desc)
            last=cls(root,'breadcrumbs')[0].xpath('.//*[@aria-current="page"]')
            if last:set_text(last[0],title)
            if path!='faq':
                prose=cls(cls(root,'info-section')[0],'prose')[0]
                links=[copy.deepcopy(a) for a in prose.xpath('.//a[@class="button"]')]
                for child in list(prose):prose.remove(child)
                prose.text=None
                append(prose,'h2',value=tr('Our approach',lang) if path=='about' else title)
                append(prose,'p',value=words[path+'-body'][lang])
                for a in links:prose.append(a)
                if path!='about':
                    a=append(prose,'a',{'class':'text-link','href':'/faq/'},tr('Frequently asked questions',lang))
                else:
                    story=cls(root,'story-content')[0]
                    ps=story.xpath('./p[not(@class)]')
                    set_text(ps[0],desc)
                    for p in ps[1:]:story.remove(p)
        if path=='': 
            # The visual headline needs a natural phrase rather than literal word substitutions.
            variants={'es':('Láminas botánicas','vintage.'),'it':('Stampe botaniche','vintage.'),'fr':('Estampes botaniques','vintage.'),'de':('Botanische','Vintage-Drucke.'),'pt':('Gravuras botânicas','vintage.')}
            h=cls(root,'hero-content')[0].xpath('./h1')[0];set_text(h,variants[lang][0]);append(h,'br');append(h,'em',value=variants[lang][1])
        if path.startswith('art/'):
            p=prods[path.split('/')[-1]]
            # Palette is useful search metadata, but display it in the local language too.
            pal=cls(root,'palette')
            if pal:set_text(pal[0],translate_palette(p['palette'],lang))
    palette={
      'Terracotta':'Terracota|Terracotta|Terre cuite|Terrakotta|Terracota','Cream':'Crema|Crema|Crème|Creme|Creme','Olive':'Oliva|Oliva|Olive|Oliv|Oliva','Ivory':'Marfil|Avorio|Ivoire|Elfenbein|Marfim','Blue':'Azul|Blu|Bleu|Blau|Azul','Coral':'Coral|Corallo|Corail|Koralle|Coral','Ink':'Tinta|Inchiostro|Encre|Tinte|Tinta','Green':'Verde|Verde|Vert|Grün|Verde','Gold':'Dorado|Oro|Or|Gold|Dourado','Umber':'Sombra|Terra d’ombra|Ombre|Umbra|Terra de sombra','Jade':'Jade|Giada|Jade|Jade|Jade','Black':'Negro|Nero|Noir|Schwarz|Preto','Sand':'Arena|Sabbia|Sable|Sand|Areia','Charcoal':'Carbón|Carbone|Charbon|Kohle|Carvão','Sage':'Salvia|Salvia|Sauge|Salbei|Sálvia','Ochre':'Ocre|Ocra|Ocre|Ocker|Ocre','Stone':'Piedra|Pietra|Pierre|Stein|Pedra','Taupe':'Topo|Tortora|Taupe|Taupe|Taupe','Grey':'Gris|Grigio|Gris|Grau|Cinza','Indigo':'Índigo|Indaco|Indigo|Indigo|Índigo','Crimson':'Carmesí|Cremisi|Cramoisi|Karmesin|Carmesim','Sepia':'Sepia|Seppia|Sépia|Sepia|Sépia','White':'Blanco|Bianco|Blanc|Weiß|Branco','Orange':'Naranja|Arancione|Orange|Orange|Laranja','Rust':'Óxido|Ruggine|Rouille|Rost|Ferrugem','Verdigris':'Verdigrís|Verderame|Vert-de-gris|Grünspan|Verdete','Burgundy':'Burdeos|Bordeaux|Bordeaux|Bordeauxrot|Bordô','Soft Pink':'Rosa suave|Rosa tenue|Rose doux|Zartrosa|Rosa suave','Violet':'Violeta|Viola|Violet|Violett|Violeta'}
    def translate_palette(p,lang):
        if lang=='en':return p
        return ' · '.join(palette.get(x,'|'.join([x]*5)).split('|')[codes.index(lang)-1] for x in p.split(' · '))
    messages={'digitalPreview':'Digital download preview','comingSoon':'Coming soon','save':'Save','removeFavorite':'Remove from favorites:','view':'View','artwork':'artwork','artworks':'artworks','from':'From','print':'art print','matching':'matching','added':'Added to your preview bag.','viewBag':'View bag','qty':'Qty','remove':'Remove','quantity':'Quantity','quantityFor':'Quantity for','unframed':'Unframed print concept','emptyBag':'Your shopping bag is empty.','browseArt':'Browse art','inches':'in'}
    locales={'en':'en_US','es':'es_ES','it':'it_IT','fr':'fr_FR','de':'de_DE','pt':'pt_BR'}
    for lang in codes:
        loc=copy.deepcopy(data)
        for c in loc['categories']:
            if lang!='en':
                c['name'],c['description']=loc_cat(c['slug'],lang);c['short']=tr(c['short'],lang)
        for p in loc['products']:
            if lang!='en':p['description']=products[p['slug']][lang];p['style']=tr(p['style'],lang);p['palette']=translate_palette(p['palette'],lang);p['name']=tr(p['name'],lang)
            p['searchTerms']=' '.join(x['name']+' '+x['short'] for x in loc['categories'] if x['slug'] in p['categories'])
        datadir=out/(lang if lang!='en' else '');datadir.mkdir(exist_ok=True)
        (datadir/'catalog-data.js').write_text('window.SOPHIA_CATALOG = '+json.dumps(loc,ensure_ascii=False,separators=(',',':'))+';\nwindow.SOPHIA_UI = '+json.dumps({k:tr(v,lang) for k,v in messages.items()},ensure_ascii=False)+';\n')
        for path,m in pages.items():
            root=html.document_fromstring(templates[path]);root.set('lang',lang)
            head=root.find('head')
            title,desc=meta_for(path,m,lang)
            if path.startswith('collections/') and lang!='en':desc=desc[:desc.rfind('. ',0,158)+1] if '. ' in desc[:158] else desc.split('. ')[0]+'.'
            fulltitle=title+' | Sophia Art House'
            set_text(head.find('title'),fulltitle)
            head.xpath('./meta[@name="description"]')[0].set('content',desc)
            if lang!='en':
                for el in root.xpath('//body//*'):
                    if el.tag in {'script','style','svg','path','circle'}:continue
                    if el.text:el.text=tr(el.text,lang)
                    if el.tail:el.tail=tr(el.tail,lang)
                    for attr in ('alt','aria-label','placeholder','title'):
                        if el.get(attr):el.set(attr,tr(el.get(attr),lang))
                # Meta descriptions are shortened for snippets; use full guide copy in body.
                local_content(root,path,lang,title,categories[path.split('/')[-1]][lang] if path.startswith('collections/') else desc)
                for el in root.xpath('//*[@href or @action or @src]'):
                    for attr in ('href','action','src'):
                        link=el.get(attr,'')
                        if link=='/catalog-data.js':el.set(attr,'/'+lang+link)
                        elif attr in ('href','action') and link!='/freebies/' and link.startswith('/') and not link.startswith('//') and not re.search(r'\.[a-zA-Z0-9]+$',link):el.set(attr,'/'+lang+link)
            # Language chooser stays on the equivalent localized page.
            util=cls(root,'utilities')[0]
            switch=etree.Element('details',{'class':'language-switch'})
            summary=append(switch,'summary',{'aria-label':tr('Language',lang)},lang.upper()+' ▾')
            ul=append(switch,'ul')
            for code,name in langs.items():
                a=append(append(ul,'li'),'a',{'href':route(path,code),'lang':code,'hreflang':code},name)
                if code==lang:a.set('aria-current','true')
            util.insert(0,switch)
            canonical=absolute(path,lang)
            append(head,'link',{'rel':'canonical','href':canonical})
            append(head,'meta',{'name':'robots','content':'index,follow,max-image-preview:large' if m['index'] else 'noindex,follow'})
            if m['index']:
                for code in codes:append(head,'link',{'rel':'alternate','hreflang':code,'href':absolute(path,code)})
                append(head,'link',{'rel':'alternate','hreflang':'x-default','href':absolute(path,'en')})
            og={'og:title':fulltitle,'og:description':desc,'og:url':canonical,'og:site_name':'Sophia Art House','og:locale':locales[lang],'og:type':'article' if m['kind']=='Article' else 'website','og:image':domain+m['image']}
            for k,v in og.items():append(head,'meta',{'property':k,'content':v})
            for code in codes:
                if code!=lang:append(head,'meta',{'property':'og:locale:alternate','content':locales[code]})
            for k,v in {'twitter:card':'summary_large_image','twitter:title':fulltitle,'twitter:description':desc,'twitter:image':domain+m['image']}.items():append(head,'meta',{'name':k,'content':v})
            if m['index']:
                org={'@type':'Organization','@id':domain+'/#organization','name':'Sophia Art House','url':domain+'/','logo':domain+'/assets/sophia-logo.webp'}
                website={'@type':'WebSite','@id':domain+'/#website','url':domain+'/','name':'Sophia Art House','inLanguage':codes,'publisher':{'@id':org['@id']}}
                entity={'@type':m['kind'],'@id':canonical+'#page','url':canonical,'name':title,'description':desc,'inLanguage':lang,'isPartOf':{'@id':website['@id']},'image':domain+m['image']}
                if m['kind']=='Article':entity.update(headline=title,author={'@id':org['@id']},publisher={'@id':org['@id']},datePublished='2026-12-27',dateModified='2026-12-27',mainEntityOfPage=canonical)
                graph=[org,website,entity]
                crumbs=cls(root,'breadcrumbs')
                if crumbs:
                    entries=[]
                    for el in crumbs[0]:
                        if el.get('aria-hidden')=='true':continue
                        label=el.text_content().strip()
                        if label:entries.append({'@type':'ListItem','position':len(entries)+1,'name':label,'item':domain+el.get('href') if el.get('href') else canonical})
                    if len(entries)>1:
                        graph.append({'@type':'BreadcrumbList','@id':canonical+'#breadcrumb','itemListElement':entries});entity['breadcrumb']={'@id':canonical+'#breadcrumb'}
                append(head,'script',{'type':'application/ld+json'},json.dumps({'@context':'https://schema.org','@graph':graph},ensure_ascii=False).replace('</','<\\/'))
            target=datadir/path/'index.html';target.parent.mkdir(parents=True,exist_ok=True)
            target.write_text(etree.tostring(root,encoding='unicode',method='html',doctype='<!doctype html>'),encoding='utf-8')
    NS='http://www.sitemaps.org/schemas/sitemap/0.9';XHTML='http://www.w3.org/1999/xhtml'
    ET.register_namespace('',NS);ET.register_namespace('xhtml',XHTML)
    sitemap=ET.Element('{'+NS+'}urlset')
    for path,m in pages.items():
        if not m['index']:continue
        for code in codes:
            u=ET.SubElement(sitemap,'{'+NS+'}url');ET.SubElement(u,'{'+NS+'}loc').text=absolute(path,code)
            for alt in codes+['x-default']:
                ET.SubElement(u,'{'+XHTML+'}link',{'rel':'alternate','hreflang':alt,'href':absolute(path,'en' if alt=='x-default' else alt)})
    ET.ElementTree(sitemap).write(out/'sitemap.xml',encoding='utf-8',xml_declaration=True)
    index=ET.Element('{'+NS+'}sitemapindex')
    for path in ('/sitemap.xml','/sitemap-blog.php','/sitemap-products.php'):
        entry=ET.SubElement(index,'{'+NS+'}sitemap')
        ET.SubElement(entry,'{'+NS+'}loc').text=domain+path
    for filename in ('sitemap','sitemap-index.xml'):
        ET.ElementTree(index).write(out/filename,encoding='utf-8',xml_declaration=True)
    (out/'robots.txt').write_text('User-agent: *\nDisallow:\nSitemap: '+domain+'/sitemap\n',encoding='utf-8')
