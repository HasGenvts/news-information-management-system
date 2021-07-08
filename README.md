 应有的数据库表名和字段



art(**art_id**,cat_id,title,content,pubtime,author,comm,lastup,arttag,pic,thumb)

cat (**cat_id**, cat_name, cat_num)

comment (**comment_id**, art_id, nick, content, ip, pubtime, email)

role (**role_id**, role_name)

tag (**tag_id,** art_id, tag)

user (**id**,name,password,salt,role_id,mail)

以此关系模式在mysql数据库中建立对应的表。

