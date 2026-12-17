<?php
defined('BASEPATH') OR exit;

class Preview extends CI_Controller
{
    public function index()
    {
        require APPPATH.'config/database.php';
        $input = static function ($key) {
            return is_string($_GET[$key] ?? null) ? trim(substr($_GET[$key], 0, 160)) : '';
        };
        $q = $input('q');
        $browse = $input('browse');
        $choices = ['author'=>'Author', 'reader'=>'Narrator','title'=>'Title', 'genre'=>'Genre/Subject', 'language'=>'Language'];
        if (!isset($choices[$browse])) $browse = '';
        $advanced = isset($_GET['advanced']);
        $id = max(0,(int)$input('book'));
        $reader = $id ? 0 : max(0,(int)$input('reader'));
        $profile = [];
        $shelf = $input('shelf') === 'recent' ? 'recent' : '';
        $tracks = $featured = $authors = $extras = [];
        $home = !$reader && !$id && !$shelf && !$advanced && !$browse && $q === '' && !isset($_GET['q']);
        $page = $home ? 1 : max(1, min(10000, (int)$input('page')));
        $limit = $home ? 8 : (isset($_GET['suggest']) ? 6 : 24);
        $releases = $news = $books = $stats = [];
        $more = false;
        $message = '';
        $infoSlug=$id || $reader ? '' : $input('info');
        $entry=max(0,(int)$input('entry'));
        $names=$directory=[];
        $entryName=$markup=$infoTitle='';
        $listing=$inProgress=false;
        $genreMap=$branches=[];
        $activeStates="('open','fully_subscribed','proof_listening','validation')";
        $blog=$id || $reader ? '' : $input('blog');
        $article=null;
        if ($blog!=='') {
            $home=false;
            $this->load->helper(['catalog_news','site_pages']);
            $news=lvBlogPosts();
            $infoTitle='LibriVox Blog';
            if ($blog!=='all') {
                foreach($news as $post) {
                    if (basename($post[2])!==$blog) continue;
                    $article=$post;
                    $infoTitle=$post[0];
                    if (!empty($post[4])) $markup=lvPageMarkup($post[4],lvPages());
                    break;
                }
                if (!$article) {
                    http_response_code(404);
                    $message='This article is no longer in the recent feed. Try the official archive below.';
                }
            }
        } elseif ($infoSlug==='api-info') {
            $home=false;
            $infoTitle='API documentation';
        } elseif ($infoSlug!=='') {
            $home=false;
            $this->load->helper('site_pages');
            $directory=lvPages();
            if (!preg_match('/^[a-z0-9-]+$/D',$infoSlug)) $infoSlug='pages';
            if ($infoSlug==='pages' && $directory) $infoTitle='Community pages';
            elseif (isset($directory[$infoSlug])) {
                $infoTitle=$directory[$infoSlug][0];
                $markup=lvPageMarkup($directory[$infoSlug][1],$directory);
                if (!$markup) $message='Use the original page link below to read this page.';
            } else {
                http_response_code($directory?404:503);
                $infoTitle='Page unavailable';
            }
        } else try {
            if (!$db['default']['database'] || !extension_loaded('mysqli')) throw new RuntimeException();
            $conn = $this->load->database($db['default'], true);
            if (!$conn->conn_id) throw new RuntimeException();
            $query = static function ($sql, $args = []) use ($conn) {
                $res = $conn->query($sql, $args);
                if (!$res) throw new RuntimeException();
                return $res->result_array();
            };
            // Cache only fixed public catalog queries. No user searches, accounts or HTML.
            $publicRows = static function ($sql, $args=[]) use ($query) {
                $path=APPPATH.'cache/lv-list-'.hash('sha256',serialize([$sql,$args])).'.json';
                if (is_file($path) && filemtime($path)>time()-300) {
                    $rows=json_decode(@file_get_contents($path)?:'null',true);
                    if (is_array($rows)) return $rows;
                }
                $rows=$query($sql,$args);
                if (!is_dir(dirname($path))) @mkdir(dirname($path),0750,true);
                $json=json_encode($rows,JSON_INVALID_UTF8_SUBSTITUTE);
                if ($json!==false) @file_put_contents($path,$json,LOCK_EX);
                return $rows;
            };
            $author = "SELECT GROUP_CONCAT(DISTINCT TRIM(CONCAT_WS(' ',a.first_name,a.last_name)) SEPARATOR ', ')
                       FROM project_authors pa JOIN authors a ON a.id=pa.author_id WHERE pa.project_id=p.id";
            $genre = "SELECT GROUP_CONCAT(DISTINCT g.name SEPARATOR ', ') FROM project_genres pg
                      JOIN genres g ON g.id=pg.genre_id WHERE pg.project_id=p.id";
            $sql = "SELECT p.id, p.title, p.title_prefix, p.date_catalog, p.project_type, p.totaltime, p.num_sections,
                    p.coverart_jpg, p.coverart_thumbnail, p.url_iarchive, l.language, ($author) AS authors, ($genre) AS genres
                    FROM projects p LEFT JOIN languages l ON l.id=p.language_id WHERE p.status='complete'";
            if ($id && isset($_GET['playlist']) && !isset($_GET['suggest'])) {
                // Only return audio for completed projects. Preserve the empty playlist and 404 cases.
                $tracks = $query("SELECT s.id,s.title,s.section_number,s.mp3_128_url,s.mp3_64_url
                    FROM projects p LEFT JOIN sections s ON s.project_id=p.id
                    WHERE p.id=? AND p.status='complete' ORDER BY s.section_number,s.id",[$id]);
                if (!$tracks) http_response_code(404);
                elseif ($tracks[0]['id']===null) $tracks=[];
            } elseif ($id) {
                $books = $query(str_replace('SELECT p.id,', "SELECT p.description,p.zip_url,p.zip_size,p.url_text_source,p.url_project,
                    p.person_bc_id,p.person_mc_id,p.person_pl_id,
                    (SELECT display_name FROM users WHERE id=p.person_bc_id) AS bc,
                    (SELECT display_name FROM users WHERE id=p.person_mc_id) AS mc,
                    (SELECT display_name FROM users WHERE id=p.person_pl_id) AS pl,p.id,",$sql).' AND p.id=?',[$id]);
                if (!$books) {
                    http_response_code(404);
                    $message = 'This recording is unavailable.';
                } else {
                    if (!isset($_GET['playlist'])) {
                        $authors = $query("SELECT DISTINCT a.first_name,a.last_name,a.author_url FROM authors a JOIN project_authors pa ON a.id=pa.author_id WHERE pa.project_id=?",[$id]);
                        $extras = $query("SELECT label,url FROM project_urls WHERE project_id=? ORDER BY `order`",[$id]);
                    }
                    $tracks = $query("SELECT s.title,s.section_number,s.playtime,s.mp3_128_size,s.mp3_64_size,s.mp3_128_url,s.mp3_64_url,
                        (SELECT GROUP_CONCAT(DISTINCT CONCAT(u.id,':',REPLACE(u.display_name,'||',' ')) SEPARATOR '||') FROM section_readers sr
                        JOIN users u ON u.id=sr.reader_id WHERE sr.section_id=s.id) AS narrators
                        FROM sections s WHERE s.project_id=? ORDER BY s.section_number,s.id",[$id]);
                }
            } else {
                $args = [];
                if ($reader) {
                    $entry=0;
                    $profiles = is_file(APPPATH.'config/narrator-profiles.php') ? require APPPATH.'config/narrator-profiles.php' : [];
                    $info = $query("SELECT u.id,u.display_name,
                        (SELECT COUNT(DISTINCT s.project_id) FROM section_readers sr JOIN sections s ON sr.section_id=s.id
                         JOIN projects p ON p.id=s.project_id WHERE sr.reader_id=u.id AND p.status='complete') AS total
                        FROM users u WHERE u.id=? HAVING total>0 OR EXISTS
                        (SELECT 1 FROM projects p WHERE p.status='complete' AND ? IN (p.person_bc_id,p.person_mc_id,p.person_pl_id))",[$reader,$reader]);
                    if (!$info) {
                        http_response_code(404);
                        $message = 'This contributor has no public credits.';
                    } else {
                        $profile=$info[0]+lvProfileData($reader)+($profiles[$reader]??[]);
                    }
                    $sql.=" AND p.id IN (SELECT s.project_id FROM section_readers sr JOIN sections s ON s.id=sr.section_id WHERE sr.reader_id=?)";
                    $args[]=$reader;
                    $q=$browse=$shelf='';
                }
                $groups=[
                    'author'=>["authors x JOIN project_authors r ON r.author_id=x.id JOIN projects p ON p.id=r.project_id","TRIM(CONCAT_WS(' ',x.first_name,x.last_name))","x.last_name,x.first_name","p.id IN (SELECT project_id FROM project_authors WHERE author_id=?)"],
                    'language'=>["languages x JOIN projects p ON p.language_id=x.id","x.language","x.language","p.language_id=?"],
                    'genre'=>["genres x JOIN project_genres r ON r.genre_id=x.id JOIN projects p ON p.id=r.project_id","x.name","x.name","p.id IN (SELECT project_id FROM project_genres WHERE genre_id=?)"],
                    'reader'=>["users x JOIN section_readers r ON r.reader_id=x.id JOIN sections s ON s.id=r.section_id JOIN projects p ON p.id=s.project_id","x.display_name","x.display_name",""]
                ];
                $listing=isset($groups[$browse]) && !$shelf && !isset($_GET['suggest']) && (!$entry || $browse==='reader');
                if ($browse==='genre' && !$shelf && !isset($_GET['suggest'])) {
                    // Count direct assignments. A project may also be tagged in several child genres.
                    $rows=$publicRows("SELECT g.id,g.parent_id,g.name,
                        COUNT(DISTINCT CASE WHEN p.status='complete' THEN p.id END) AS total,
                        COUNT(DISTINCT CASE WHEN p.status IN $activeStates THEN p.id END) AS ongoing
                        FROM genres g LEFT JOIN project_genres r ON r.genre_id=g.id
                        LEFT JOIN projects p ON p.id=r.project_id
                        GROUP BY g.id,g.name,g.parent_id ORDER BY g.name,g.id");
                    $genreMap=array_column($rows,null,'id');
                    foreach ($genreMap as $key=>$genreRow) {
                        $path=[];$cursor=$key;
                        while (isset($genreMap[$cursor]) && !isset($path[$cursor])) {
                            $path[$cursor]=ltrim($genreMap[$cursor]['name'],'*');
                            $cursor=(int)$genreMap[$cursor]['parent_id'];
                        }
                        $genreMap[$key]['path']=implode(' › ',array_reverse($path));
                        if ($q!=='' && stripos($genreMap[$key]['path'],$q)===false) continue;
                        foreach ($path as $child=>$unused) {
                            $parent=(int)$genreMap[$child]['parent_id'];
                            $branches[$parent][$child]=$child;
                        }
                    }
                    if ($listing) {
                        $page=1;
                        if (empty($branches[0])) $message='No matching genres found.';
                    } elseif ($entry) {
                        $inProgress=$input('status')==='progress';
                    }
                }
                if ($listing && $browse==='genre') {
                    // All levels are available in one response.
                } elseif ($listing) {
                    [$source,$label,$sortBy]=$groups[$browse];
                    $where="p.status='complete' AND $label<>''";
                    if ($q!=='') {
                        $where.=" AND $label LIKE ? ESCAPE '!'";
                        $args[]='%'.strtr($q,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
                    }
                    $limit=48;
                    $fetchNames=$page===1 && !$args ? $publicRows : $query;
                    $names=$fetchNames("SELECT x.id,$label AS label,COUNT(DISTINCT p.id) AS total FROM $source WHERE $where GROUP BY x.id,$sortBy ORDER BY $sortBy,x.id LIMIT 49 OFFSET ".(($page-1)*$limit),$args);
                    if(count($names)>$limit){array_pop($names);$more=true;}
                    if(!$names)$message='No matching names found.';
                } else {
                if ($entry && isset($groups[$browse]) && $browse!=='reader' && !$shelf) {
                    [$source,$label,,$condition]=$groups[$browse];
                    if ($browse==='genre') {
                        $entryName=$genreMap[$entry]['path']??'';
                        if ($inProgress) {
                            $sql="SELECT p.id,p.title,p.title_prefix,p.status,l.language,($author) AS authors
                                FROM projects p LEFT JOIN languages l ON l.id=p.language_id WHERE p.status IN $activeStates";
                        }
                    } else $entryName=$query("SELECT $label AS label FROM $source WHERE x.id=? AND p.status='complete' LIMIT 1",[$entry])[0]['label']??'';
                    $sql.=" AND ".$condition;
                    $args[]=$entry;
                    $q='';
                }
                if ($q !== '') {
                    $fields = [
                        'title'=>"CONCAT_WS(' ',p.title_prefix,p.title)",
                        'language'=>'l.language'
                    ];
                    $indexes = [
                        'author'=>"SELECT pa.project_id FROM project_authors pa JOIN authors a ON a.id=pa.author_id WHERE CONCAT_WS(' ',a.first_name,a.last_name)",
                        'genre'=>"SELECT pg.project_id FROM project_genres pg JOIN genres g ON g.id=pg.genre_id WHERE g.name",
                        'reader'=>"SELECT s.project_id FROM users u JOIN section_readers sr ON sr.reader_id=u.id JOIN sections s ON s.id=sr.section_id WHERE u.display_name"
                    ];
                    $terms = [];
                    foreach ($fields+$indexes as $key=>$expr) {
                        if ($browse && $browse !== $key) continue;
                        $match = "$expr LIKE ? ESCAPE '!'";
                        $terms[] = isset($indexes[$key]) ? "p.id IN ($match)" : $match;
                        $args[] = '%'.strtr($q, ['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
                    }
                    $sql .= ' AND ('.implode(' OR ', $terms).')';
                }
                if ($browse === 'reader') {
                    $sql = str_replace('SELECT p.id,', "SELECT (SELECT MIN(u.display_name) FROM sections s
                        JOIN section_readers sr ON sr.section_id=s.id JOIN users u ON u.id=sr.reader_id
                        WHERE s.project_id=p.id) AS narrator,p.id,", $sql);
                }
                $sort = ['reader'=>'narrator','author'=>'authors', 'title'=>'p.title', 'genre'=>'genres', 'language'=>'l.language'];
                $order = ($home || $shelf) ? 'p.date_catalog DESC, p.id DESC' : ($sort[$browse] ?? 'p.title').', p.title, p.id';
                if ($entry && $browse==='genre') $order='p.title,p.id';
                if ($browse === 'reader') $sql .= " HAVING narrator IS NOT NULL";
                if (!$entry && in_array($browse,['genre','author'],true)) $sql .= ' HAVING '.$sort[$browse]." IS NOT NULL AND ".$sort[$browse]." <> ''";
                if (!isset($_GET['suggest'])) $sql=str_replace('SELECT p.id,','SELECT LEFT(p.description,1200) AS description,p.zip_url,p.zip_size,p.id,',$sql);
                if ($home) {
                    $this->load->helper('catalog_news');
                    $news = lvBlogPosts();
                    $releases = $publicRows($sql.' ORDER BY p.date_catalog DESC,p.id DESC LIMIT 10');
                    $books = $publicRows($sql.' AND p.id IN (314,253,449,56,271,200,332) ORDER BY FIELD(p.id,314,253,449,56,271,200,332)');
                    if ($books && (int)$books[0]['id'] === 314) $featured = array_shift($books);
                } else $books = $query($sql." ORDER BY $order LIMIT ".($limit+1).' OFFSET '.(($page-1)*$limit), $args);
                if (count($books)>$limit) { array_pop($books); $more = true; }
                if (!$books && !$reader) $message = $inProgress?'No matching projects in progress.':'No matching audiobooks found.';
                if ($home) {
                    $stats = $publicRows("SELECT COUNT(*) AS works, COUNT(DISTINCT p.language_id) AS languages,
                        SUM(p.language_id<>1) AS nonenglish,
                        (SELECT COUNT(DISTINCT reader_id) FROM section_readers) AS readers,
                        (SELECT COUNT(*) FROM projects WHERE date_catalog IS NOT NULL AND date_catalog>'0001-01-01'
                         GROUP BY EXTRACT(YEAR_MONTH FROM date_catalog) ORDER BY EXTRACT(YEAR_MONTH FROM date_catalog) DESC LIMIT 1 OFFSET 1) AS previous_month
                        FROM projects p WHERE p.status='complete'")[0];
                }
            }
            }
        } catch (Throwable $e) {
            if (!$books) {
                http_response_code(503);
                $message = 'Catalog unavailable. Check the database connection and imported tables.';
            }
        }
        $this->load->view('preview', compact('blog','article','genreMap','branches','inProgress','infoSlug','infoTitle','directory','markup','listing','names','entryName','entry','news','releases','reader','profile','authors','extras','id','tracks','featured','shelf','q','home','browse','choices','page','advanced','books','stats','message','more'));
    }
}
