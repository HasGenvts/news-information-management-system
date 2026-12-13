<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Role;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::updateOrCreate(['slug' => 'admin'], [
            'name' => '超级管理员',
            'description' => '拥有全部后台权限，可管理用户、栏目与内容',
        ]);

        $editorRole = Role::updateOrCreate(['slug' => 'editor'], [
            'name' => '栏目编辑',
            'description' => '可发布、编辑文章并审核评论，不能管理用户',
        ]);

        $admin = User::updateOrCreate(['email' => 'admin@news.test'], [
            'name' => 'admin',
            'password' => 'admin123',
            'role_id' => $adminRole->id,
            'is_active' => true,
        ]);

        $editor = User::updateOrCreate(['email' => 'editor@news.test'], [
            'name' => 'editor',
            'password' => 'editor123',
            'role_id' => $editorRole->id,
            'is_active' => true,
        ]);

        $categories = collect([
            ['name' => '科技前沿', 'description' => '人工智能、芯片、互联网与前沿研究', 'sort' => 1],
            ['name' => '财经观察', 'description' => '宏观经济、产业与消费市场', 'sort' => 2],
            ['name' => '文化娱乐', 'description' => '影视、出版、演出与文博', 'sort' => 3],
            ['name' => '体育竞技', 'description' => '赛事、青训与体育产业', 'sort' => 4],
            ['name' => '时政要闻', 'description' => '政策、政务与公共治理相关报道', 'sort' => 0],
        ])->map(function (array $row, int $index) {
            return Category::updateOrCreate(['slug' => Str::slug('cat-'.$index)], [
                'name' => $row['name'],
                'description' => $row['description'],
                'sort' => $row['sort'],
            ]);
        });

        $articles = [
            [
                'cat' => 1, 'title' => '国产大模型进入应用深水区，企业开始算投入产出账',
                'author' => '科技日报', 'tags' => ['大模型', '人工智能', '企业服务'], 'cover' => 0,
                'content' => "经历了一轮参数竞赛之后，大模型厂商的竞争重心转向落地成本与推理效率。多家企业表示，今年更关注单位 token 成本、私有化部署难度和业务闭环，而不是单纯追逐榜单排名。\n\n在一家制造业企业的试点中，模型被接入设备维护知识库，工程师用自然语言就能检索历史工单。项目负责人说，真正节省时间的不是生成能力，而是把散落在文档、邮件和聊天记录里的经验整理成了可检索的结构。\n\n业内普遍认为，接下来一年决定成败的是数据治理和场景选择，而不是模型参数规模。",
            ],
            [
                'cat' => 1, 'title' => '端侧芯片竞争升温，手机厂商把算力塞进本地',
                'author' => '经济观察报', 'tags' => ['芯片', '端侧 AI'], 'cover' => 1,
                'content' => "新一代移动芯片把 NPU 算力提升到了可以本地运行十亿参数模型的水平。厂商演示的场景集中在通话摘要、实时翻译与相册检索——这些任务对延迟敏感，也不适合把原始数据传到云端。\n\n不过端侧模型的可用性仍受内存带宽和功耗限制。多位工程师提到，真正的难点是让模型在发热可控的前提下持续工作，而不是跑一次跑分。",
            ],
            [
                'cat' => 2, 'title' => '县域消费观察：小城里的新业态正在长出来',
                'author' => '经济日报', 'tags' => ['消费', '县域经济'], 'cover' => 2,
                'content' => "即时零售、社区团购和本地生活服务在县域市场加速渗透。与一线城市不同，这里的供给更分散，履约半径更短，夫妻店和本地连锁反而更容易跑通模型。\n\n一位在县城经营三家门店的店主说，平台带来的不只是订单，还有对库存的重新理解：过去靠经验备货，现在能看到哪些商品在雨天卖得更好。",
            ],
            [
                'cat' => 2, 'title' => '制造业 PMI 重回扩张区间，中小企业信心有所修复',
                'author' => '经济观察报', 'tags' => ['制造业', '宏观数据'], 'cover' => 3,
                'content' => "最新公布的制造业采购经理指数回升至荣枯线以上，新订单和生产分项同时改善。分析人士提醒，单月数据不足以确认趋势，还要观察出口订单和库存周期的配合情况。\n\n中小企业反映，融资成本有所下降，但应收账款周期仍然偏长，现金流压力没有根本缓解。",
            ],
            [
                'cat' => 2, 'title' => '外贸结构在变：机电产品占比提升，新兴市场成增量',
                'author' => '新华财经', 'tags' => ['外贸', '产业升级'], 'cover' => 4,
                'content' => "海关数据显示，机电产品和高技术产品在出口中的比重继续提升，对新兴市场的出口增速高于整体水平。\n\n企业端的感受是订单更碎、更急，交付周期被压缩。这倒逼工厂把排产系统与客户系统打通，柔性生产能力成为新的门槛。",
            ],
            [
                'cat' => 3, 'title' => '国产动画电影市场回暖，原创 IP 成破局关键',
                'author' => '中国文化报', 'tags' => ['动画', '电影', 'IP'], 'cover' => 0,
                'content' => "今年多部国产动画电影取得不错的口碑与票房，题材从神话改编扩展到现实生活与科幻想象。观众结构也在变化，成年观众占比明显上升。\n\n制片方表示，一部动画的前期开发往往需要三到五年，真正的壁垒在于世界观设计和稳定的制作管线，而不是单部作品的爆款运气。",
            ],
            [
                'cat' => 3, 'title' => '博物馆热持续升温，年轻人为什么爱逛展',
                'author' => '光明日报', 'tags' => ['博物馆', '文化消费'], 'cover' => 1,
                'content' => "节假日里，热门博物馆的预约名额常常在开放后几分钟内被抢空。社交平台上的打卡内容，让不少原本冷门的专题展进入大众视野。\n\n博物馆方面也在调整：延长开放时间、增加讲解场次、把文创产品做成独立品牌。有馆长坦言，流量带来关注，也带来保护与体验之间的平衡难题。",
            ],
            [
                'cat' => 3, 'title' => '演出市场回归理性，内容质量决定复购',
                'author' => '文汇报', 'tags' => ['演出', '文旅'], 'cover' => 2,
                'content' => "经历了去年的爆发式增长，演出市场今年增速放缓，观众对票价与内容的匹配度更加敏感。\n\n主办方开始把预算从宣发转向制作，一些中小型剧場通过驻场演出形成稳定客流。行业共识是，靠稀缺性卖票的阶段正在过去。",
            ],
            [
                'cat' => 4, 'title' => '青训体系改革三年：从选材到输送，链条正在被打通',
                'author' => '中国体育报', 'tags' => ['青训', '足球'], 'cover' => 3,
                'content' => "过去三年，多地重建了从校园足球到职业梯队的衔接机制，选材范围从少数足球特色校扩展到全区县。\n\n教练们更看重的是比赛数量：一名十三岁的球员一年需要至少三十场正式比赛，才能形成稳定的判断能力。",
            ],
            [
                'cat' => 4, 'title' => '联赛收官战上演逆转好戏，主队补时绝杀锁定亚军',
                'author' => '体坛周报', 'tags' => ['联赛', '足球'], 'cover' => 4,
                'content' => "收官战第 93 分钟，主队通过一次角球战术完成头球破门，把比分改写为 2 比 1，也把赛季排名从第四推到第二。\n\n主教练赛后说，球队上半程一度陷入连败，转折点是调整了中场站位，让边路球员获得更多前插空间。",
            ],
            [
                'cat' => 5, 'title' => '城市更新进入精细化阶段，老街区改造不再只是刷墙',
                'author' => '半月谈', 'tags' => ['城市更新', '治理'], 'cover' => 0,
                'content' => "多地老旧小区改造从外立面翻新转向管网、停车、养老设施等系统性工程。居民参与机制成为项目能否落地的关键。\n\n一位社区工作者说，最难的不是施工，而是让不同楼栋的居民就加装电梯的费用分摊达成一致。",
            ],
            [
                'cat' => 5, 'title' => '基层医疗补短板：县域医共体如何留住患者',
                'author' => '人民日报', 'tags' => ['医疗', '公共服务'], 'cover' => 1,
                'content' => "县域医共体通过远程会诊和专家下沉，让常见病在县内就能解决。数据显示，县域内就诊率稳步提升。\n\n挑战依然存在：人才留不住、设备利用率低、信息系统互不联通。多位院长认为，下一步要把考核从门诊量转向健康结果。",
            ],
        ];

        $tagMap = [];
        foreach ($articles as $i => $row) {
            $category = $categories[$row['cat'] - 1];
            $publishedAt = Carbon::now()->subDays(count($articles) - $i);

            $article = Article::updateOrCreate(['slug' => 'news-'.($i + 1)], [
                'title' => $row['title'],
                'excerpt' => Str::limit(strip_tags($row['content']), 90),
                'content' => $row['content'],
                'cover_image' => 'uploads/covers/cover'.($row['cover'] + 1).'.png',
                'author' => $row['author'],
                'category_id' => $category->id,
                'user_id' => $admin->id,
                'status' => Article::STATUS_PUBLISHED,
                'views' => 120 + $i * 37,
                'published_at' => $publishedAt,
            ]);

            $tagIds = [];
            foreach ($row['tags'] as $name) {
                $tag = $tagMap[$name] ??= Tag::firstOrCreate(['name' => $name]);
                $tagIds[] = $tag->id;
            }
            $article->tags()->sync($tagIds);
        }

        $comments = [
            [0, '算法民工', 'dev@example.com', '成本才是关键，榜单好看没用。'],
            [0, '匿名用户', 'anon@example.com', '私有化部署的门槛还是太高了。'],
            [2, '县城青年', null, '我们这边即时零售确实方便了不少。'],
            [3, '工厂老张', null, '订单是回来了，回款还是慢。'],
            [6, '看展的人', 'museum@example.com', '周末根本约不上，建议加夜场。'],
            [8, '青训教练', null, '比赛数量这块说到点子上了。'],
        ];

        foreach ($comments as [$index, $nickname, $email, $content]) {
            $article = Article::where('slug', 'news-'.($index + 1))->first();
            if (! $article) {
                continue;
            }

            Comment::updateOrCreate(
                ['article_id' => $article->id, 'nickname' => $nickname, 'content' => $content],
                [
                    'email' => $email,
                    'is_approved' => true,
                    'ip' => '127.0.0.1',
                    'created_at' => $article->published_at->copy()->addHours(3),
                    'updated_at' => $article->published_at->copy()->addHours(3),
                ]
            );
        }

        $this->command?->info('演示数据写入完成：2 个账号、5 个栏目、12 篇文章、'.Tag::count().' 个标签。');
    }
}