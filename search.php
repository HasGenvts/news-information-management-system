<meta charset="UTF-8">
<?php
// 获取搜索关键字
require ('./lib/init.php');
$searchWord = $_POST['search'];
if(trim($searchWord) === '') error('检索的关键字不能为空！','javascript:history.back(-1)');

//查询5个栏目
$sql = "select cat_num,cat_name,cat_id from cat order by cat_id limit 5";
$cats = mGetAll($sql);

//查询评论数最高的5篇文章
$sql = "select title,art_id from art order by comm desc limit 5";
$hotarts = mGetAll($sql);

//查询最新四条评论评论
$sql = "select content from comment order by comment_id desc limit 5";
$comments = mGetAll($sql);

$where = "and title like '%$searchWord%'";



//查询所有的文章
$sql = "select art.art_id,author,title,content,pubtime,comm,cat_name,thumb from art inner join cat on 
art.cat_id = cat.cat_id where 1 " . $where ;
$arts = mGetAll($sql);
$page = 0;

// 当前栏目无文章 跳转到首页
if (empty($arts)){
    header('location:index.php');
}
require(ROOT . '/view/front/index.html');
?>
