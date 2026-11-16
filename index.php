<?php
// ============================================================================
// ★★★ FIX VERSION: 2026-07-16-v41 ★★★
// 修正項目:
//   1. [v41-BUG / 方針転換] DD67000等のYouTube検索結果ボタンで無関係な動画が
//      再生されるBUGが、v39/v40のjina.ai対策(ヘッダー追加)後も再発した。
//      原因調査の結果、(a) v40のヘッダー修正が実は本番に反映されていなかった、
//      (b) 反映後に再検証するとjina.ai自体が403から401 Unauthorizedへ挙動を
//      変えており、ヘッダーで回避しても今度は認証エラーで弾かれることが判明した。
//      jina.aiスクレイプ経由での「それらしい動画を推測して自動再生」という
//      方式自体がjina.ai側の仕様変更に永続的に追随し続けねばならず根本的に
//      不安定と判断し、ユーザー指示によりfetchAndCollect()内の検索URL処理を
//      廃止。検索URLは他の「動画ページでないURL」(ホームページ等)と全く同じ
//      共通分岐で扱うようにし、YouTube自身の検索結果ページへの直接画面遷移に
//      統一した(スクレイプ・推測を挟まないため、無関係な動画が再生される
//      可能性がそもそも存在しない)。
//   2. 既知の残課題として明記: NEXT/ランダムプール経路(fetchSearchResultIds、
//      「次へ」ボタン連打や統合ランダム再生時に検索結果を追加取得する経路)は
//      今回のスコープ外——jina.ai失敗時にDEFAULT_BG_VIDEO_ID(無関係な固定動画)
//      へフォールバックする経路が残っている。次回対応が必要。
// ----------------------------------------------------------------------------
// ★★★ (旧) FIX VERSION: 2026-07-16-v40 ★★★
// 修正項目:
//   1. [v40-BUG / 根本原因] DD67000に限らず「YouTube検索結果の動画が全て無関係な
//      動画に差し替わる」BUGの真因を特定・修正。r.jina.ai がYouTube検索結果ページを
//      スクレイプする際、通常のfetch(ヘッダー無し)だとYouTube側から403 Forbiddenを
//      返され、動画へのリンクを一切含まない空のページ(ナビ画像のみ)しか取得できなく
//      なっていた(v37/v38時点では正常だったが、その後jina.ai側の挙動が変化したと
//      見られる)。これによりcollectRelevantSearchIds/collectSearchResultIdsが
//      常に0件となり、無関係な動画へのフォールバックが「全ての検索結果ボタン」で
//      発生していた(DD67000のハイフン表記ゆれは副次的な問題で、本質はこちら)。
//      修正: 全てのr.jina.ai向けfetch()に `X-Respond-With: markdown` ヘッダーを
//      追加(jina.ai公式のCORSプリフライトで許可されていることを確認済み)。これに
//      より403を回避し、実際の検索結果(動画タイトル・リンクとも正常)を取得できる
//      ようになった。
// ----------------------------------------------------------------------------
// ★★★ (旧) FIX VERSION: 2026-07-16-v39 ★★★
// 修正項目:
//   1. [v39-BUG] 「JBL DD67000」ボタン等、検索ワードに区切り文字が無いのに実際の
//      動画タイトル側が「DD-67000」のようにハイフン/スペース入り型番表記になっている
//      場合、collectRelevantSearchIds()/isTitleRelevant() の部分一致が失敗し、
//      関連動画0件→無関係な動画(おすすめ・Shorts棚等)への全件フォールバックが
//      発生していた(v37/v38の関連性フィルタ自体は機能していたが、区切り文字の
//      表記ゆれを吸収していなかった)。
//      修正: stripSeparators() でハイフン・アンダースコア・空白(全角含む)を除去して
//      から比較するようにし、"DD67000" と "DD-67000" のような表記ゆれを許容する。
// ----------------------------------------------------------------------------
// ★★★ (旧) FIX VERSION: 2026-06-24-v38 ★★★
// 修正項目:
//   1. [v38] YouTube検索結果リンク(youtube.com/results?search_query=...)で
//      「検索ワードと無関係な動画が再生される」BUGを全経路で根治:
//      - 背景再生で検索URLを扱う経路はすべて fetchAndCollect()/fetchSearchResultIds()
//        を通る(シリーズボタン switchSeries→playAtUrlIndex / 起動イントロ
//        playIntroStep / NEXT・統合プール fetchSearchResultIds / 再検索
//        redoSearchOnce)。この2関数の検索結果抽出を関連性フィルタに統一。
//        ※ 言語カードの cardLinks 検索リンクは元々 YouTube検索ページへ直接遷移する
//          だけで背景再生しないため対象外(=もともと無関係動画再生は起きない)。
//      - collectRelevantSearchIds() を jina.ai の出力形式差に強い2段判定へ強化:
//          Pass A: markdown リンク [タイトル](URL) のリンクテキスト(=タイトル)に
//                  検索ワードのトークンが含まれるIDだけを出現順で採用(最も正確)。
//          Pass B: Aが0件のとき、各動画リンク直前の近傍テキスト(120字)に
//                  トークンが出るIDを採用(タイトルをリンクテキストにしない形式向け。
//                  次の結果のタイトル誤検出を避けるため前方のみ参照)。
//          A・Bとも0件 → collectSearchResultIds()→collectYouTubeIds() に段階
//          フォールバックするため従来動作からの後退なし。
//      - これにより「おすすめ動画・Shorts棚・広告・サイドバー候補」のIDが除外され、
//        DD67000 等の検索結果は実際に関連する上位動画のみ再生される。
// ----------------------------------------------------------------------------
// ★★★ (旧) FIX VERSION: 2026-06-24-v37 ★★★
// 修正項目:
//   1. [v37-BUG] シリーズの YouTube検索結果リンク(DD67000 等
//      youtube.com/results?search_query=...)で「検索ワードと無関係な動画が
//      再生される」BUGを修正:
//      - 根本原因: 検索結果ページを jina.ai でスクレイプし collectSearchResultIds()
//        が watch?v=/youtu.be/shorts/embed のIDを「ドキュメント出現順」で全部拾うが、
//        そのページには本来の検索結果に加え「おすすめ動画・Shorts棚・広告・サイドバー
//        候補」のIDも大量に含まれる。その上位2本を再生していたため、DD67000 と無関係な
//        動画が頻繁に再生されていた。再生後タイトルで判定する beginSearchRelevanceWatch
//        は後追い(1回のみ)で取りこぼしていた。
//      - 修正: collectRelevantSearchIds(text, query) を新設。jina markdown のリンク
//        [タイトル](URL) を解析し、そのリンク自身のタイトルに検索ワードのトークンが
//        含まれるIDだけを出現順で残す(無関係動画を抽出段階で排除)。
//        ・fetchAndCollect() の検索URL分岐 → 関連抽出を最優先で適用
//          (シリーズボタン switchSeries→playAtUrlIndex / イントロ playIntroStep /
//           再検索 redoSearchOnce はすべてこの経路を通る)
//        ・fetchSearchResultIds() (NEXT/ランダムプール経路) にも同適用
//        ・関連IDが0本なら collectSearchResultIds()→collectYouTubeIds() に
//          段階フォールバックするため、従来動作からの後退は無い。
// ----------------------------------------------------------------------------
// ★★★ (旧) FIX VERSION: 2026-06-12-v36 ★★★
// 修正項目:
//   1. [v36-BUG1] 「最初に自動再生される動画だけ音量調整が効かない」BUGの再修正:
//      - v35の残存不具合: 「音を出したい意思」と「実際にアンミュート成立」を
//        単一フラグ __audioUnlocked で兼用していた。起動直後はプレイヤーAPI
//        (unMute/setVolume)がまだ使えず applyUnmuteFromSlider() は失敗するのに、
//        スライダーinputハンドラ等が __audioUnlocked=true を無条件に立てていたため、
//        「アンロック済みのつもりで実際はミュートのまま」状態に固まっていた。
//        ページを開いて即スライダーを触る操作で再現し、最初の動画だけ無音/無反応、
//        2本目以降(プレイヤーready後)は正常、という症状になっていた。
//      - 修正: フラグを2つに分離。
//          __wantAudio    = ユーザーが音を出したい意思(ジェスチャ発生で true)
//          __audioUnlocked = 実際に unMute/iframe差し替えが成立(確定で true)
//        (a) __audioUnlocked は applyUnmuteFromSlider()/syncVolumeFromSlider() が
//            実際に unMute できたときだけ立てる(失敗時は立てない)。
//        (b) syncVolumeFromSlider() のミュート判定ゲートを __wantAudio に変更。
//        (c) onPlayerReady は __wantAudio 表明済みなら ready時にアンミュート再適用。
//            起動直後にスライダーを触って当時未readyでも、ready後に音が戻る。
//            (一度でもユーザー操作があれば sticky activation で遅延unMute可)
//        (d) 新規プレイヤー/Shorts iframe の初期muteも __wantAudio で判定し、
//            意思表明後の2本目以降は最初から音付きで生成(再ジェスチャ不要)。
// ----------------------------------------------------------------------------
// ★★★ (旧) FIX VERSION: 2026-06-12-v35 ★★★
// 修正項目:
//   1. [v35-BUG1] 「最初の動画だけ音量調整が効かない」BUGの本修正:
//      - 根本原因: 起動時の最初の再生は autoplay=1 で開始されるが、ユーザー操作が
//        無い状態ではブラウザの自動再生ポリシーにより「ミュート時のみ自動再生可」と
//        なる。YouTubeプレイヤー/iframeはこの制約下で自動ミュートして再生するため、
//        API経由の unMute()/setVolume() を呼んでも音が戻らなかった。
//        さらに最初の動画が Shorts(iframe)の場合、syncVolumeFromSlider() は
//        YT.Player専用で iframe には一切効かず、スライダー操作も無反応だった。
//      - 修正:
//        (a) 最初のユーザー操作(クリック/タップ/キー)を全画面で1度だけ捕捉する
//            bindAudioUnlockOnce() を追加。そのジェスチャ内で unMute()+setVolume()
//            (iframeの場合は mute=1→mute=0 へ src 差し替え)を実行し音声をアンロック。
//        (b) 最初のプレイヤー/Shorts埋め込みは明示的に mute=1 で生成し、確実に自動再生。
//        (c) スライダー操作時に applyUnmuteFromSlider() を呼び iframe にも対応。
//        (d) 音量スライダーの初期値を 0→50 に変更(アンミュート時に無音になる問題を回避)。
//        (e) onPlayerReady / syncVolumeFromSlider はアンロック前はミュート維持し、
//            API状態と実状態の不一致を防止。
// ----------------------------------------------------------------------------
// ★★★ (旧) FIX VERSION: 2026-06-11-v30 ★★★
// 修正項目:
//   1. [v30] 「最初の動画が意図しない一時停止で固まり、画面クリック/PLAYでも
//            再生されない」「シリーズボタン後も一時停止できない」BUGを修正:
//            - 根本原因: v28/v29 で導入した「最初の1本を頭出し一時停止」機能。
//              コールド起動時はユーザー操作(ジェスチャ)がまだ無いため、
//              クロスオリジンのYouTube iframe に対しブラウザの自動再生ポリシーが
//              autoplay も親ページからの playVideo() もブロックし、
//              プレイヤーが再生不能状態のまま固まっていた。その壊れた状態が
//              後続(シリーズボタン)の再生・一時停止操作にも波及していた。
//            - 修正: 頭出し一時停止機能(__ytInitialPause 経路)を完全撤去。
//              最初の1本も通常どおり autoplay で再生(v27以前の挙動に復帰)。
//              startIntroSequence / instantiateYtBgPlayer / onPlayerReady /
//              injectEmbedIframe から該当分岐を削除。
//   2. [v30] YouTube検索結果で無関係な動画が再生されるBUGの追加修正:
//            - v29 の collectSearchResultIds は host(youtube.com)必須の正規表現で、
//              jina.ai が host無し/相対リンク(/watch?v=ID)で返すと空振りし、
//              従来の雑な collectYouTubeIds にフォールバックしていた。
//            - 修正: host非依存で watch?v=/youtu.be/shorts/embed をドキュメント
//              出現順(=検索上位順)に抽出。検索ステップは「上位2本を順番に」再生。
// ============================================================================
// ★★★ (旧) FIX VERSION: 2026-06-11-v29 ★★★
// 修正項目:
//   1. [v29-BUG] 最初に再生される動画が「頭出し一時停止」のまま固まり、
//               画面クリック/PLAYボタンでも再生再開できないBUGを修正:
//               - 原因: v28は新規プレイヤーを autoplay=1 で生成し
//                 onPlayerReady で pauseVideo() していたため、autoplay と
//                 pauseVideo() が競合し再生不能状態で固まっていた。
//               - 修正: __ytInitialPause 時は autoplay=0 でプレイヤーを生成し
//                 CUED(頭出し一時停止)状態にする。onPlayerReady では
//                 pauseVideo() を呼ばずフラグを落とすだけ。
//                 → ユーザー操作の playVideo() で確実に再生再開できる。
//   2. [v29-BUG] YouTube検索結果URLで無関係な動画が再生されるBUGを修正:
//               - 原因: collectYouTubeIds() はパターン優先順で並ぶうえ
//                 おすすめ/Shorts棚/広告の動画IDまで拾い、さらに
//                 そのプールから「ランダム2本」を選んでいたため
//                 検索クエリと無関係な動画が頻繁に再生されていた。
//               - 修正: collectSearchResultIds() を新設し watch?v=/youtu.be/
//                 shorts/embed の実リンクのみをページ出現順(=関連度順)で抽出。
//                 検索結果ステップは「上位2本を順番に」再生(ランダム廃止)。
//                 (空振り時は従来 collectYouTubeIds にフォールバック)
// ============================================================================
// ★★★ (旧) FIX VERSION: 2026-06-11-v28 ★★★
// 修正項目:
//   1. [v28] 起動時の最初の1本を頭出し一時停止で表示する仕様に変更:
//               - 新変数 __ytInitialPause (bool): true = 次に再生される1本だけ
//                 頭出しで一時停止する。startIntroSequence() で true にセット。
//               - onPlayerReady: __ytInitialPause が true なら pauseVideo() し
//                 フラグを false に落とす (2本目以降は通常自動再生)
//               - instantiateYtBgPlayer (loadVideoById分岐): フラグが true なら
//                 cueVideoById を使い再生を開始しない
//               - injectEmbedIframe (Shorts): フラグが true なら
//                 iframe の autoplay=0 で埋め込み、フラグを false に落とす
// ============================================================================
// ★★★ (旧) FIX VERSION: 2026-06-11-v26 ★★★
// 修正項目:
//   1. [v26] YouTube検索結果URLの再生を「ランダム2本→次URL/画面遷移」に変更:
//               - 旧: 検索結果を無制限にランダム再生し続ける
//               - 新: 検索結果からランダムに2本だけ再生し、
//                     2本目終了後は次のURL/ホームページへ自動的に画面遷移する
//               - 対象: イントロシーケンス中(playIntroStep)・
//                       シリーズ順次再生中(playAtUrlIndex)のいずれも同仕様
//               - 新変数: __srqIds(選択済みID), __srqPlayCount(消化本数),
//                         __srqOnDone(2本後コールバック)
//   2. [v26/v25] 起動時再生をSEARCH_SERIES先頭から順番再生に変更:
//               - buildIntroQueue: GT/CT特別処理を削除し、
//                 SEARCH_SERIES全シリーズのurls全本を上から順にキューに積むのみ
// [v24以前の修正項目]
//   1. [v24] シリーズボタン押下時の仕様をv20以前に復帰:
//               - ボタン押下 → 背景で再生 (v21の即画面遷移を廃止)
//               - 同じボタンを複数回押すたびに nextUrlIdx が +1 循環し、
//                 ストックされている全URLを順番に確実に再生できる
//               - タイトル(ytNowTitle)/URLリンク(ytNowUrl)クリック時は
//                 外部サイト/YouTube/その他ページへ同タブ画面遷移
//   2. [v24] setNowPlayingDisplay: URLクリック処理を全URL同タブ遷移に統一
//               - YouTube直接動画URL → buildNowPlayingNavUrl() でt=付与
//               - YouTube検索/Google検索/Facebook/その他 → そのまま遷移
//               - (旧) YouTube以外はtarget="_blank"別タブ → (新) 全URL同タブ遷移
//   3. [v24] ytNowTitle/ytNowUrlのtitle属性を汎用表現に変更:
//               「タップ → 動画/ページを開く」
// ============================================================================
// [過去バージョン履歴]
//   1. クリックハンドラ: __userClickedSeries で同押下判定
//   2. switchSeries: __onErrorRetryCount/ytBgFallbackUsed リセット
//   3. onPlayerError: 101/150エラー時に次URLへスキップ
//   4. playAtUrlIndex: jina.ai失敗時にフォールバック
//   5. skipToNext: tryPlayItem リトライロジック
//   6. [v10] イントロ再生順: 英語GT×1→日本語GT×1→CT1上2本→CT2上2本→操作パネル順次
//   7. [v11-BUG1] STOPボタンがiframe(Shorts等)で止まらないBUG修正
//   8. [v11-BUG2] NowPlayingタイトル・URLがGT内容に化けるBUG修正
//   9. [v11-BUG3] 画面クリックでiframe再生が止まらないBUG修正
//  10. [v11-UI] 操作パネル: BACK/REW/Play/Stop/FF/NEXT の6ボタン分離
//               REW=10秒巻き戻し / FF=10秒早送り / Loop+Status を別行
//  11. [v12-BUG4] スマホでYouTubeが途切れ途切れになるBUG修正
//               - vq:'hd2160' / setPlaybackQuality('hd2160') 削除 → ABR自動適応
//               - instantiateYtBgPlayer: ytBgPlayer存在時はloadVideoByIdで差し替え
//               - prepareHost: iframeモード以外はYTプレイヤーを破壊しない
//  12. [v13-BUG5] シリーズボタンのURLが動画ページでないホームページ
//               (ショップ/Google検索結果ページ等)の場合のBUG修正:
//               - 従来: jina.aiでページをスクレイプし、ページ内の無関係な動画を再生
//               - 修正: isPlayableVideoUrl()で判定し、
//                 (a) ボタン押下時(switchSeries) → 同じ画面のままそのページへ遷移(現ページを置換)
//                 (b) 自動再生/イントロ中(fetchAndCollect) → cb(null)でスキップ
//               - 壊れた 'ngFIhttps://...' プレフィックスURLも修正
//  13. [v14] Google検索URLを最新版で開く機能:
//               - switchSeries でGoogle検索URL(www.google.com/search?q=...)を検出
//               - q= パラメータの検索ワードのみ抽出し、sxsrf/ei/biw/bih/gs_lp等の
//                 古いセッションパラメータを除去したクリーンなURLで最新検索を実行
//               - udm= パラメータ(Google AI Mode等)は保持
//  14. [v15-BUG6] YouTube検索結果URL(youtube.com/results?search_query=...)のBUG修正:
//               - 従来: isPlayableVideoUrl()がyoutube.comを含む全URLを「再生可能」と判定
//                 → switchSeriesのlocation.assign()分岐をスルー
//                 → jina.aiでスクレイプするも検索結果HTMLからIDが取れず再生不能
//               - 修正: isPlayableVideoUrl()で /results を含むYouTube URLを除外
//                 → switchSeriesのwindow.location.assign()でブラウザ直接遷移
//               - 対象: UESGI上杉3件・その他youtube.com/results?search_query=... 全件
//  15. [v16] 背景チェックOFF/タイトルクリック時の画面遷移バグ修正:
//               - チェックを外した瞬間にYouTube等への遷移が起きなかったBUGを修正
//                 (window.open→window.location.assign / ytBgQueue非依存の実装に刷新)
//               - 遷移時に getCurrentTime() で再生位置(秒)を取得し
//                 YouTube URL末尾に ?t=秒 を付与して途中再生位置から開く
//               - タイトル(ytNowTitle)クリック時も同様に再生時間付きURLへ遷移
//                 (BGオン時は従来通り次へスキップ)
//               - NowPlayingのURLリンク(ytNowUrl)クリック時も再生時間を付与
//               - ヘルパー関数追加: getCurrentPlaybackSeconds() / buildYtUrlWithTime()
//                 / getCurrentYtUrlWithTime()
//  16. [v17] チェックを外しても文言が「背景で再生しない」に変わらないBUG修正:
//               - ラベル<span>に id(ytBgPlayModeEn/ytBgPlayModeJa)を付与
//               - onBgModeChange/初期化時に applyBgModeLabel() でEN/JA文言を切替
//                 ON :「Play in Background」「（背景で再生する）」
//                 OFF:「Not playing in background」「（背景で再生しない）」
//  17. [v18] 初回アクセス時のデフォルトを「チェックなし(背景で再生しない)」に変更:
//               - localStorage未保存時の既定値 true→false
//               - HTML初期状態も checked属性/checkedクラス除去・OFF文言で出力
//                 (JS実行前のフラッシュ防止)
//               - フレッシュ起動時は __ytReturnMode 未設定のため自動遷移しない
//  18. [v19] デフォルト=チェックON に戻す＋強制リセット＋アクセラレータ対策強化:
//               - 新規ブラウザセッション(閉じて開き直し)を sessionStorage で検知し
//                 (a) localStorage を強制 '1' に, (b) CacheStorage/ServiceWorker 削除,
//                 (c) チェックを強制ON にして表示
//               - 既定値(localStorage未保存)も true(背景で再生する)に統一
//               - HTTPヘッダーに Surrogate-Control/CDN-Cache-Control/Vary/動的ETag 追加
//                 (LOLIPOPアクセラレータ等の共有キャッシュ対策)
//  19. [v20] NOW PLAYINGクリック時のYouTube遷移仕様を変更:
//               - 旧仕様(v16)「背景の現在の再生位置(?t=現在秒)から続きを見る」を廃止
//               - 新仕様: タイトル(ytNowTitle)/URLリンク(ytNowUrl)クリック時、
//                 (a) ストックURLに時間指定(t=...)があれば → その時間で開く
//                 (b) 時間指定がもともと無ければ          → 動画の最初(頭出し)で開く
//                 いずれも window.location.assign() で同タブ画面遷移(再生途中でも即遷移)
//               - 追加: currentStockStartSeconds / currentStockVideoId で
//                 「ストックURL由来の開始秒数」を追跡(instantiateYtBgPlayerで記録)
//               - ヘルパー追加: buildNowPlayingNavUrl()
//               - getCurrentPlaybackSeconds()等のv16現在位置系はクリック処理から不使用化
//               - シリーズボタンの背景再生動作・遷移処理は従来通り(変更なし)
//  20. [v21] シリーズボタン押下時も背景再生せず即YouTubeへ画面遷移:
//               - switchSeries末尾の playAtUrlIndex() 呼び出しを廃止
//               - ボタン押下時の遷移ルール:
//                 (a) YouTube直接動画URL  → 時間指定(t=...)があればその時間で、無ければ頭出し
//                 (b) YouTube検索結果URL  → youtube.com/results?search_query=... のままで遷移
//                 (c) Google検索URL       → q=のみ抽出したクリーンURL(udm=保持)で遷移
//                 (d) その他URL(Facebook等) → そのURLへそのまま遷移
//               - v13-BUG5/v14のisPlayableVideoUrl判定分岐も統合(全URL共通の遷移処理へ一本化)
//  21. [v22] 言語カードクリック後の /aruaru・/aruaru-lady・/rakuten-mobile 遷移を同ドメイン対応:
//               - 従来: 常に https://audiocafe.tokyo/... のフルURLへ遷移
//               - 修正: __acNavBase() ヘルパーで現在のホストを判定し、
//                 (a) audiocafe.tokyo からのアクセス → 相対パス(/aruaru/等)で遷移
//                 (b) 別ドメイン(ala.tokyo/aon.co.jp等)からのアクセス → フルURLで遷移
//               - 対象: makeAcNavAruaruUrl / makeAcNavAruaruLadyUrl / makeAcNavRakutenMobileUrl
//  22. [v23] 言語カード遷移先: 任意ドメイン配下のパス存在確認をPHP側で実施:
//               - PHP: $_SERVER['DOCUMENT_ROOT'] 基準で file_exists()/is_dir() により
//                 /aruaru・/aruaru-lady・/rakuten-mobile の実在を確認
//               - 結果を __AC_NAV_LOCAL = {aruaru:bool, aruaruLady:bool, rakutenMobile:bool}
//                 としてページ内JSに埋め込む
//               - JS: __acNavUrl() ヘルパーが __AC_NAV_LOCAL を参照し、
//                 (a) true  → 相対パス(/aruaru/等)で遷移（同ドメイン優先）
//                 (b) false → https://audiocafe.tokyo/... のフルURLで遷移
//               - audiocafe.tokyo 以外のドメイン(ala.tokyo等)でも、
//                 そのDocumentRoot配下に各ディレクトリがあれば優先的に相対パス遷移する
//               - v22の __acNavBase()（ホスト名文字列比較）を廃止・置換
// ============================================================================

// ★ キャッシュ無効化ヘッダー (Lolipopアクセラレータ・プロキシ・CDN対策)
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, private');
header('Pragma: no-cache');
header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
// 中間キャッシュ(リバースプロキシ/アクセラレータ/CDN)向け
header('Surrogate-Control: no-store');
header('CDN-Cache-Control: no-store');
header('Vary: *');
// レスポンスごとに必ず変わる ETag を付与し、共有キャッシュのヒットを防ぐ
header('ETag: "' . bin2hex(random_bytes(8)) . '"');

// ============================================================================
// index.php - 統合版 (ルート1枚で完結・LOLIPOP対応)
// 動作モード:
//   1. ?lang なし   → 言語カード表示 (130カ国)
//   2. ?lang=ja     → 言語カードを閉じて、日本語ビジネスページを表示(翻訳なし)
//   3. ?lang=XX(他) → 言語カードを閉じて、ビジネスページ + LIST 表示、Google翻訳適用
// ============================================================================

$lang = isset($_GET['lang']) ? preg_replace('/[^a-zA-Z-]/', '', $_GET['lang']) : '';

// ★ [v23] 同ドメイン配下の /aruaru・/aruaru-lady・/rakuten-mobile の存在をPHPで確認。
// file_exists() でサーバー上のファイルを直接チェックするため、
// 他ドメインからのアクセスでも「そのドメインのDocumentRoot配下」に実際にあるかどうかを判定できる。
// 結果はJS変数 __AC_NAV_LOCAL としてページ内に埋め込み、言語カードの遷移先URL生成に使用する。
$_ac_nav_docroot = rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/');
$_ac_nav_local = [
    'aruaru'        => (is_dir($_ac_nav_docroot . '/aruaru')        || file_exists($_ac_nav_docroot . '/aruaru/index.php')),
    'aruaruLady'    => (is_dir($_ac_nav_docroot . '/aruaru-lady')   || file_exists($_ac_nav_docroot . '/aruaru-lady/index.php')),
    'rakutenMobile' => (is_dir($_ac_nav_docroot . '/rakuten-mobile') || file_exists($_ac_nav_docroot . '/rakuten-mobile/index.php')),
];

// mixlist=1 で lang 未指定時は ja 扱い
if (isset($_GET['mixlist']) && $lang === '') {
    $lang = 'ja';
}

// モード判定
$is_mixlist = isset($_GET['mixlist']);

// ★ 動画ランチャーモード (?mode=videolauncher)
$is_videolauncher = (isset($_GET['mode']) && $_GET['mode'] === 'videolauncher');

$is_cards_mode =
    (!$is_mixlist && !$is_videolauncher && ($lang === '' || $lang === 'ja'));

$is_ja_mode =
    ($lang === 'ja');

$is_translate_mode =
    (!$is_videolauncher && $lang !== '' && $lang !== 'ja'); // 言語カード＆/top要約LIST表示モード（日本語含む）

if (!$is_cards_mode) {
  header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
  header('Pragma: no-cache');
  header('Expires: 0');
}

// ==== SEED URLS (LIST構築用) =======================================
$SEED_URLS = [
  'https://ameblo.jp/www-aon/entry-12962652333.html',
  'https://ameblo.jp/www-aon/entry-12962682099.html',
  'https://ameblo.jp/www-aon/entry-12962730844.html',
  'https://ameblo.jp/www-aon/entry-12962730913.html',
  'https://ameblo.jp/www-aon/entry-12962730979.html',
  'https://ameblo.jp/www-aon/entry-12962011505.html',
  'https://ameblo.jp/www-aon/entry-12962045006.html',
  'https://ameblo.jp/www-aon/entry-12962004102.html',
  'https://ameblo.jp/www-aon/entry-12962649046.html',
  'https://ameblo.jp/www-aon/',
  'https://ameblo.jp/www-aon/entry-12959607919.html',
  'https://www.youtube.com/shorts/vXl0uoGnLC4',
  'https://www.facebook.com/reel/1531954871786867?locale=ja_JP',
  'https://www.youtube.com/shorts/M8XoS_8aDVA',
  'https://www.facebook.com/reel/1868606027121912?locale=ja_JP',
  'https://www.youtube.com/shorts/UfGxkRl0b9M',
  'https://www.facebook.com/reel/1829377097726495?locale=ja_JP',
  'https://www.youtube.com/shorts/YAEujI3VMrI',
  'https://www.facebook.com/reel/2520685188346999?locale=ja_JP',
  'https://www.youtube.com/shorts/3m6QXmKhYl4',
  'https://www.facebook.com/reel/999057156114660?locale=ja_JP',
  'https://www.youtube.com/shorts/GwycKGbec9s',
  'https://www.facebook.com/reel/2605431916518997?locale=ja_JP',
  'https://youtube.com/results?sp=mAEA&search_query=%E6%97%A5%E6%9C%AC+icbm',
  'https://www.youtube.com/shorts/RlXPYNx_VXM',
  'https://www.youtube.com/watch?v=ZKRBr5Zb6uY',
  'https://www.facebook.com/reel/1326008972738162/?app=fbl',
  'https://ameblo.jp/www-aon/entry-12959906889.html',
  'https://www.facebook.com/reel/1252821293014874?locale=ja_JP',
  'https://youtube.com/shorts/Gjw-1pT_-7Y?si=Ktpi7rcv5ts0-NDp',
  'https://www.youtube.com/watch?v=LhgFCvEP6j4',
  'https://www.facebook.com/reel/1826943584644565?locale=ja_JP',
  'https://www.youtube.com/watch?v=D2kWEZCP0F0',
  'https://www.facebook.com/reel/3593109567493701?locale=ja_JP',
  'https://www.youtube.com/watch?v=_DJ6E4LSLno',
  'https://www.youtube.com/watch?v=8ZyOiVvg9k0',
  'https://www.facebook.com/reel/901170439352064?locale=ja_JP',
  'https://www.youtube.com/watch?v=Ku3W4DWC-dw',
  'https://www.facebook.com/reel/917629584502965?locale=ja_JP',
  'https://www.youtube.com/results?search_query=%E7%84%A1%E4%BA%BA%E9%81%8B%E8%BB%A2%E3%80%80%E7%95%91',
  'https://www.youtube.com/shorts/esHyIvz7Iu0',
  'https://www.facebook.com/reel/1239737814444113?locale=ja_JP',
  'https://www.youtube.com/watch?v=siBWwWz6RSg',
  'https://www.facebook.com/reel/1491040635870813?locale=ja_JP',
  'https://www.youtube.com/watch?v=ufGJUrNDmdA',
  'https://www.facebook.com/reel/1992382882156066?locale=ja_JP',
  'https://drive.google.com/file/d/14YSfs6JKVG9KlWNVUFpWCqVP1IRrzNdZ/view?usp=sharing',
  'https://www.youtube.com/watch?v=jSp-q5i1RrI',
  'https://www.facebook.com/reel/1240151174191698?locale=ja_JP',
  'https://drive.google.com/file/d/1pWs_iRENaqQl3iXPBIOJB-jpKH36rNM1/view?usp=sharing',
  'https://www.youtube.com/results?search_query=ESD+Acoustic+Super+Dragon',
  'https://www.facebook.com/reel/4295909847399642?locale=ja_JP',
  'https://drive.google.com/file/d/1JToOcHhoXufyOJheDqRZojsfKVAHJtji/view?usp=sharing',
  'https://www.youtube.com/watch?v=sTbnmKUqZ3U',
  'https://www.facebook.com/reel/1436690014582378?locale=ja_JP',
  'https://ameblo.jp/www-aon/entry-12957176948.html?frm=theme',
  'https://www.youtube.com/watch?v=9MUH2gowaK8',
  'https://www.facebook.com/reel/944373501589168?locale=ja_JP',
  'https://drive.google.com/file/d/1O4Irl0xmXE82BIzS8sOaZpy5pHOFeemD/view?usp=sharing',
  'https://www.youtube.com/@yoshisuntv7502',
  'https://www.youtube.com/results?search_query=%E3%83%A8%E3%83%BC%E3%83%AD%E3%83%83%E3%83%91%E3%80%80TV%E3%80%80%E7%A5%9E%E9%81%93%E3%80%80',
  'https://drive.google.com/file/d/1kPOW_S8oW81SvqLnlWPAKgS1k0TN2ygd/view?usp=sharing',
  'https://www.facebook.com/reel/796082626860292?locale=ja_JP',
  'https://www.youtube.com/results?search_query=%E3%82%A4%E3%82%B9%E3%83%A9%E3%83%A0%E6%95%99%E3%80%80%E3%82%AD%E3%83%AA%E3%82%B9%E3%83%88%E6%95%99%E3%80%80%E3%82%A2%E3%83%8B%E3%83%A1%E3%80%80%E3%82%A2%E3%83%8B%E3%83%A1%E3%82%BD%E3%83%B3%E3%82%B0',
  'https://www.youtube.com/results?search_query=%E6%97%A5%E6%9C%AC%E3%80%80%E6%97%85%E8%A1%8C%E3%80%80%E8%8C%B6%E9%81%93%E3%80%80%E6%9B%B8%E9%81%93%E3%80%80%E5%90%88%E6%B0%97%E9%81%93%E3%80%80%E7%9D%80%E7%89%A9%E3%80%80%E6%B8%A9%E6%B3%89',
  'https://www.youtube.com/results?search_query=MITSUIBISHI%E3%80%80SpaceJET%E3%80%80%E3%83%AA%E3%83%BC%E3%82%B8%E3%83%A7%E3%83%8A%E3%83%AB%E3%82%B8%E3%82%A7%E3%83%83%E3%83%88%E3%80%80%E3%80%802026%E3%80%80',
  'https://www.youtube.com/results?search_query=hondajet+echelon+2600',
  'https://www.youtube.com/watch?v=pMOrmB1XZF4',
  'https://www.youtube.com/results?search_query=%E6%97%A5%E6%9C%AC%E3%80%80%E6%95%99%E6%8E%88%E3%80%80%E3%82%B4%E3%83%9F%E3%81%A7%E3%80%80%E7%A0%82%E6%BC%A0%E3%80%80%E7%B7%91%E5%8C%96%E3%80%80',
  'https://www.youtube.com/watch?v=gCBWEDutzN8',
  'https://www.facebook.com/reel/2374823542941143?locale=ja_JP',
  'https://www.youtube.com/watch?v=K_U6ln18KTo',
  'https://www.facebook.com/reel/2089460388563331?locale=ja_JP',
  'https://www.youtube.com/results?search_query=%E6%AD%8C%E5%BF%83%E3%82%8A%E3%81%88',
  'https://www.youtube.com/results?search_query=%E4%B8%89%E7%94%B0%E3%82%8A%E3%82%87%E3%81%86',
  'https://www.google.com/search?q=%E5%AF%AE%E8%B2%BB%E7%84%A1%E6%96%99+%E6%97%A5%E6%89%95%E3%81%84&oq=%E5%AF%AE%E8%B2%BB%E7%84%A1%E6%96%99+%E6%97%A5%E6%89%95%E3%81%84&gs_lcrp=EgZjaHJvbWUyBggAEEUYOdIBCTM0NDFqMGoxNagCCLACAQ&sourceid=chrome&ie=UTF-8&jbr=sep:0',
  'https://www.daijob.com/en/',
  'https://www.daijob.com/',
  'https://ameblo.jp/www-aon/entry-12738618944.html',
  'https://www.r-agent.com/kensaku/',
  'https://www.google.com/search?q=%E6%9C%88%E9%A1%8D240%E4%B8%87%E5%86%86%E3%80%80%E6%A1%88%E4%BB%B6&sca_esv=c04783e6906b025b&sxsrf=ANbL-n5S1hSDYTctSiotMAA_1wU-y9YC0A%3A1770077076354&ei=lDuBaeanFYKk2roPqdyCkAE&biw=1707&bih=739&aic=0&ved=0ahUKEwjmwfH6grySAxUCklYBHSmuABIQ4dUDCBE&uact=5&oq=%E6%9C%88%E9%A1%8D240%E4%B8%87%E5%86%86%E3%80%80%E6%A1%88%E4%BB%B6&gs_lp=Egxnd3Mtd2l6LXNlcnAiGOaciOmhjTI0MOS4h-WGhuOAgOahiOS7tjIFEAAY7wUyBRAAGO8FMgUQABjvBTIFEAAY7wVI5xNQlAFY0RBwAXgBkAEAmAFdoAGaBqoBATm4AQPIAQD4AQGYAgqgAsEGwgIKEAAYsAMY1gQYR8ICCBAAGIAEGKIEwgIFECEYoAHCAgkQIRigARgKGCrCAgQQIRgKmAMAiAYBkAYKkgcCMTCgB-4PsgcBObgHuwbCBwUwLjkuMcgHF4AIAA&sclient=gws-wiz-serp',
  'https://www.high-performer.jp/',
  'https://www.google.com/search?q=%E3%82%A2%E3%83%A1%E3%83%AA%E3%82%AB+%E3%83%87%E3%83%BC%E3%82%BF%E3%82%B5%E3%82%A4%E3%82%A8%E3%83%B3%E3%83%86%E3%82%A3%E3%82%B9%E3%83%88+%E8%B3%87%E6%A0%BC%E5%8F%96%E5%BE%97%E8%80%85%E3%80%80%E5%B9%B4%E5%8F%8E+%E3%82%A2%E3%83%A1%E3%83%AA%E3%82%AB+%E6%97%A5%E6%9C%AC&sca_esv=c04783e6906b025b&biw=1707&bih=739&aic=0&sxsrf=ANbL-n7jotaJDpd1kgOQeHkHaZ-D3Lljww%3A1770077469460&ei=HT2BaajpG-C60-kPou6lmQI&ved=0ahUKEwjo66q2hLySAxVg3TQHHSJ3KSMQ4dUDCBE&uact=5&oq=%E3%82%A2%E3%83%A1%E3%83%AA%E3%82%AB+%E3%83%87%E3%83%BC%E3%82%BF%E3%82%B5%E3%82%A4%E3%82%A8%E3%83%B3%E3%83%86%E3%82%A3%E3%82%B9%E3%83%88+%E8%B3%87%E6%A0%BC%E5%8F%96%E5%BE%97%E8%80%85%E3%80%80%E5%B9%B4%E5%8F%8E+%E3%82%A2%E3%83%A1%E3%83%AA%E3%82%AB+%E6%97%A5%E6%9C%AC&gs_lp=Egxnd3Mtd2l6LXNlcnAiW-OCouODoeODquOCqyDjg4fjg7zjgr_jgrXjgqTjgqjjg7Pjg4bjgqPjgrnjg4gg6LOH5qC85Y-W5b6X6ICF44CA5bm05Y-OIOOCouODoeODquOCqyDml6XmnKwyCBAAGKIEGIkFMggQABiiBBiJBUjWIVDcCFj5H3ABeAGQAQCYAcMBoAHVD6oBBDEyLje4AQPIAQD4AQGYAg2gAqQJwgIKEAAYsAMY1gQYR5gDAIgGAZAGCpIHAzkuNKAHiDOyBwM4LjS4B54JwgcGMC4xMi4xyAcUgAgA&sclient=gws-wiz-serp',
  'https://atgroup.jp/',
  'https://www.google.com/search?q=%E3%83%8E%E3%83%B3%E3%82%A2%E3%83%80%E3%83%AB%E3%83%88+%E3%83%81%E3%83%A3%E3%83%83%E3%83%88%E3%83%AC%E3%83%87%E3%82%A3&sca_esv=1cf3b1e2cbd119f3&sxsrf=ANbL-n76FdgCm5M_UjXCQ7ScXz7FtH3z-Q%3A1770022998303&ei=VmiAaaCbEo_c1e8PkLXg8Qc&biw=1707&bih=739&aic=0&ved=0ahUKEwignrvAubqSAxUPbvUHHZAaOH4Q4dUDCBE&uact=5&oq=%E3%83%8E%E3%83%B3%E3%82%A2%E3%83%80%E3%83%AB%E3%83%88+%E3%83%81%E3%83%A3%E3%83%83%E3%83%88%E3%83%AC%E3%83%87%E3%82%A3&gs_lp=Egxnd3Mtd2l6LXNlcnAiKOODjuODs-OCouODgOODq-ODiCDjg4Hjg6Pjg4Pjg4jjg6zjg4fjgqNI6BdQ8RNYoRVwAXgAkAEAmAF2oAHZAaoBAzEuMbgBA8gBAPgBAZgCAKACAJgDAIgGAZIHAKAHxQGyBwC4BwDCBwDIBwCACAA&sclient=gws-wiz-serp',
  'https://www.iijmio.jp/device/fcnt/arrows_we2plus_m06.html',
  'https://onboarding.mobile.rakuten.co.jp/plans',
  'https://ameblo.jp/www-aon/entry-12956648481.html',
  'https://www.google.com/search?q=%E3%82%AD%E3%83%A3%E3%83%90%E3%82%AF%E3%83%A9+%E6%99%82%E7%B5%A65%2C000%E5%86%86+7%2C000%E5%86%86&sca_esv=1cf3b1e2cbd119f3&biw=842&bih=739&aic=0&sxsrf=ANbL-n58Sd1x252ntrelnWvDGW4QbeDx-Q%3A1770023182607&ei=DmmAab3lJP_i1e8PvoDbiAg&ved=0ahUKEwi9pKyYurqSAxV_cfUHHT7AFoEQ4dUDCBE&uact=5&oq=%E3%82%AD%E3%83%A3%E3%83%90%E3%82%AF%E3%83%A9+%E6%99%82%E7%B5%A65%2C000%E5%86%86+7%2C000%E5%86%86&gs_lp=Egxnd3Mtd2l6LXNlcnAiJ-OCreODo-ODkOOCr-ODqSDmmYLntaY1LDAwMOWGhiA3LDAwMOWGhkiDH1DLC1jzGnACeAGQAQCYAXWgAe4FqgEDMC43uAEDyAEA-AEBmAIDoAJ8wgIKEAAYsAMY1gQYR8ICCBAAGIAEGKIEwgIFEAAY7wWYAwCIBgGQBgGSBwMyLjGgB_YGsgcDMC4xuAd4wgcDMC4zyAcEgAgA&sclient=gws-wiz-serp',
  'https://www.google.com/search?q=%E7%86%9F%E5%A5%B3%E3%82%AD%E3%83%A3%E3%83%90%E3%82%AF%E3%83%A9%E3%80%80%E6%B1%82%E4%BA%BA&sca_esv=1cf3b1e2cbd119f3&biw=846&bih=749&aic=0&sxsrf=ANbL-n7JDc-JWw0-X8Vhh6RaLMZKo1J7RQ%3A1770087595471&ei=q2SBae68HLra2roPw7GC8As&ved=0ahUKEwiuvuWSqrySAxU6rVYBHcOYAL4Q4dUDCBE&uact=5&oq=%E7%86%9F%E5%A5%B3%E3%82%AD%E3%83%A3%E3%83%90%E3%82%AF%E3%83%A9%E3%80%80%E6%B1%82%E4%BA%BA&gs_lp=Egxnd3Mtd2l6LXNlcnAiHueGn-Wls-OCreODo-ODkOOCr-ODqeOAgOaxguS6ukjxKFDoAViYJHACeACQAQCYAWygAcMHqgEEMTAuMbgBA8gBAPgBAZgCAKACAJgDAIgGAZIHAKAHoAWyBwC4BwDCBwDIBwCACAA&sclient=gws-wiz-serp&jbr=sep:0',
  'https://www.youtube.com/results?search_query=%E3%82%A4%E3%83%99%E3%83%AB%E3%83%A1%E3%82%AF%E3%83%81%E3%83%B3%E3%80%80%E3%82%AC%E3%83%B3%E3%80%80%E5%8C%97%E9%87%8C%E5%A4%A7%E5%AD%A6',
  'https://youtu.be/RtsalxNnk8Y?si=QAU9dy0AwB2OafKN',
  'https://www.facebook.com/reel/858539457187978?locale=ja_JP',
  'https://www.youtube.com/watch?v=maP5EMW4vxg',
  'https://www.facebook.com/reel/2702077600170951?locale=ja_JP',
  'https://www.youtube.com/watch?v=N-nG2S62H_E',
  'https://youtu.be/cfAo6soo1YA?si=t6RZ7H24UBM6soA6',
  'https://townwork.net/viewjob/jobid_6e068aedb8fedbb0/',
  'https://chatgpt.com/c/6983f182-30a0-8320-91bb-60b38afff82e',
  'https://www.google.com/search?q=HifiMAN+SERENADE&sca_esv=73cfac6e472fb041&sxsrf=ANbL-n4Hm6NYcaVTSc6mvnOO4L68jhqKDw%3A1770168337078&source=hp&ei=EaCCadrfAvn91e8PmqrAMA&iflsig=AFdpzrgAAAAAaYKuITNWp7KL4YPf0s5D-nRHNET7i8ud&ved=0ahUKEwiarLD31r6SAxX5fvUHHRoVEAYQ4dUDCDI&uact=5&oq=HifiMAN+SERENADE&gs_lp=Egdnd3Mtd2l6IhBIaWZpTUFOIFNFUkVOQURFMgUQABiABDIFEAAYgAQyBRAAGIAEMgUQABiABDIFEAAYgAQyBRAAGIAEMgUQABiABDIFEAAYgAQyBRAAGIAEMgUQABiABEiRFlCUCliUCnABeACQAQCYAUugAUuqAQExuAEDyAEA-AEC-AEBmAIBoAJUqAIAmAMC8QWlS5k8NpbETpIHATGgB6EDsgcBMbgHVMIHAzItMcgHB4AIAA&sclient=gws-wiz',
  'https://www.google.com/search?q=DST-Lacerta+DST-DRACO+PC%E3%81%A8LAN%E6%8E%A5%E7%B6%9A&sca_esv=7da175bd9b925cd1&biw=1707&bih=739&aic=0&sxsrf=ANbL-n5DaZAc3XNEVxKRf2gjtzlGOYeRnQ%3A1770162410705&ei=6oiCad_fKtSdvr0PhNjL4Ac&ved=0ahUKEwjf_LztwL6SAxXUjq8BHQTsEnwQ4dUDCBM&uact=5&oq=DST-Lacerta+DST-DRACO+PC%E3%81%A8LAN%E6%8E%A5%E7%B6%9A&gs_lp=Egxnd3Mtd2l6LXNlcnAiJERTVC1MYWNlcnRhIERTVC1EUkFDTyBQQ-OBqExBTuaOpee2mjIIEAAYogQYiQUyBRAAGO8FMggQABiABBiiBDIFEAAY7wVIkUhQX1jCRHAHeAGQAQCYAegBoAH7EaoBBjE3LjUuMbgBA8gBAPgBAZgCGqAC4g_CAgoQABiwAxjWBBhHwgIFECEYoAHCAgYQIRgKGCqYAwCIBgGQBgqSBwYyMC41LjGgB4oosgcGMTMuNS4xuAfND8IHBjIuMjMuMcgHMIAIAA&sclient=gws-wiz-serp',
  'https://www.amazon.co.jp/dp/B0D7ZWLW2G',
  'https://www.youtube.com/results?search_query=ChatGPT%E3%81%A7RUST%E3%81%A7WEB%E9%96%8B%E7%99%BA',
  'https://ideabyishiduka.blogspot.com/2026/01/blog-post_52.html',
  'https://www.youtube.com/results?search_query=%E9%AB%98%E6%A9%8B%E3%81%82%E3%81%9A%E7%BE%8E',
  'https://www.youtube.com/results?search_query=%E9%88%B4%E6%9C%A8%E7%91%9B%E7%BE%8E%E5%AD%90',
  'https://www.youtube.com/results?search_query=%E5%A4%A7%E5%92%8C%E3%83%8F%E3%82%A6%E3%82%B9%E3%81%AE%E3%82%AA%E3%83%BC%E3%83%87%E3%82%A3%E3%82%AA%E3%83%AB%E3%83%BC%E3%83%A0%E3%80%80%E3%83%BC%E7%9F%B3%E4%BA%95%E5%BC%8F%E3%83%AA%E3%82%B9%E3%83%8B%E3%83%B3%E3%82%B0%E3%83%AB%E3%83%BC%E3%83%A0%E3%82%92%E6%8E%A1%E7%94%A8%E3%81%97%E3%81%9F%E7%90%86%E6%83%B3%E3%81%AE%E9%9F%B3%E3%82%92%E8%87%AA%E5%AE%85%E3%81%A7%E6%A5%BD%E3%81%97%E3%82%81%E3%82%8B%E5%BF%AB%E9%81%A9%E9%98%B2%E9%9F%B3%E5%AE%A4%E3%80%82%E5%A4%A7%E4%BA%8B%E3%81%AA%E3%81%AE%E3%81%AF%E6%A9%9F%E5%99%A8%E3%82%88%E3%82%8A%E7%A9%BA%E9%96%93%E3%83%BC',
  'https://ideabyishiduka.blogspot.com/2026/01/blog-post_37.html?zx=34dc68db11a0d1ce',
  'https://ideabyishiduka.blogspot.com/2026/01/20261171.html',
  'https://neovisionconsulting.blogspot.com/2025/04/tad-me1tadtad-me1tx3-3tadtad-me1tx.html',
  'https://neovisionconsulting.blogspot.com/2025/02/opt-iso-boxmdela-s110base-t.html',
  'https://neovisionconsulting.blogspot.com/2025/02/auro-cxauro-3dnew-version.html',
  'https://neovisionconsulting.blogspot.com/2025/03/24.html',
  'https://neovisionconsulting.blogspot.com/2025/02/island-songs-ai-nishida-my-favorite.html',
  'https://neovisionconsulting.blogspot.com/2025/02/amazon-music-unlimitedhiresstreo.html',
  'https://neovisionconsulting.blogspot.com/2025/02/crystal-clear-sound-test-ultimate.html',
  'https://neovisionconsulting.blogspot.com/2025/02/hi-end-sound-test-speaker-hi-res-music.html',
  'https://neovisionconsulting.blogspot.com/2025/02/fanclub-livealdea-bar-at-tokyo-2024.html',
  'https://neovisionconsulting.blogspot.com/2025/02/zard221-2021629-1750u-next.html',
  'https://www.youtube.com/results?search_query=ZARD%E3%80%80%E3%82%AA%E3%83%BC%E3%82%B1%E3%82%B9%E3%83%88%E3%83%A9',
  'https://neovisionconsulting.blogspot.com/2025/02/kokiaelsound-5v4asforzato-dst-lacerta.html',
  'https://neovisionconsulting.blogspot.com/2025/01/2025_30.html',
  'https://neovisionconsulting.blogspot.com/2025/02/dalisub-e12nsbsube12n.html',
  'https://neovisionconsulting.blogspot.com/2025/02/sonosarc-ultrasonos-sub-4124-20251240630.html',
  'https://neovisionconsulting.blogspot.com/2025/02/sonos-sub-mini-subwoofer-wifi-black.html',
  'https://neovisionconsulting.blogspot.com/2025/01/stereo.html',
  'https://neovisionconsulting.blogspot.com/2025/01/blog-post_35.html',
  'https://neovisionconsulting.blogspot.com/2025/01/40khz_24.html',
  'https://neovisionconsulting.blogspot.com/2025/02/california-dreamin-diana-krall-lp.html',
  'https://neovisionconsulting.blogspot.com/2025/01/tiglon-whitetiger-tpl-3000a-wt18mor12m.html',
  'https://neovisionconsulting.blogspot.com/2024/04/oyaideli-50-g5.html',
  'https://neovisionconsulting.blogspot.com/2022/08/thx-4.html',
  'https://neovisionconsulting.blogspot.com/2022/08/klipschs-theatre-room-speakers-have.html',
  'https://neovisionconsulting.blogspot.com/2023/01/gustarx1620230116.html',
  'https://neovisionconsulting.blogspot.com/2021/04/i-love-audio-kinoshita-monitorrey_15.html',
  'https://neovisionconsulting.blogspot.com/2020/12/audiovs-comparison-audition-audio.html',
  'https://neovisionconsulting.blogspot.com/2020/07/imax4000dream-imax-home-theater-for.html',
  'https://neovisionconsulting.blogspot.com/2022/09/imax_19.html',
  'https://neovisionconsulting.blogspot.com/2020/07/special-feature-on-audio-room-with-high_24.html',
  'https://neovisionconsulting.blogspot.com/2020/07/high-ceiling-is-ideal-for-luxury-audio_24.html',
  'https://neovisionconsulting.blogspot.com/2021/09/dan-dagostinothe-dan-dagostino-is-audio_13.html',
  'https://neovisionconsulting.blogspot.com/2024/03/wb-um200nusb-typec.html',
  'https://neovisionconsulting.blogspot.com/2024/03/facebooklm6365.html',
  'https://neovisionconsulting.blogspot.com/2024/02/blog-post_785.html',
  'https://neovisionconsulting.blogspot.com/2024/02/pc-generic-24-90-atx-24-atx-argb-psu-24.html',
  'https://neovisionconsulting.blogspot.com/2024/03/blog-post_38.html',
  'https://neovisionconsulting.blogspot.com/2024/03/hp-5-2017new-master-referencespeaker.html',
  'https://neovisionconsulting.blogspot.com/2024/03/yahoo8n7n1rca.html',
  'https://neovisionconsulting.blogspot.com/2024/03/kharma-elegance-rca-10-20000.html',
  'https://neovisionconsulting.blogspot.com/2024/03/388a2024-audioopera-rca1m328.html',
  'https://neovisionconsulting.blogspot.com/2024/02/20224224mm015748inchi508cm2inchi.html',
  'https://neovisionconsulting.blogspot.com/2024/03/ear-834p.html',
  'https://neovisionconsulting.blogspot.com/2024/03/monitor-audio-silver-rs8-black-120000-1.html',
  'https://neovisionconsulting.blogspot.com/2024/03/monitor-audio-bronze-6-walnut-1-2ch.html',
  'https://neovisionconsulting.blogspot.com/2024/02/smslusb-dacd2rgustardusb-dacr26.html',
  'https://neovisionconsulting.blogspot.com/2024/02/fostex-cw250d.html',
  'https://youtube.com/results?sp=mAEA&search_query=%E5%9C%B0%E9%9C%87%E3%81%AB%E5%BC%B7%E3%81%84%E3%82%B9%E3%83%94%E3%83%BC%E3%82%AB%E3%83%BC%E3%82%B9%E3%82%BF%E3%83%B3%E3%83%89',
  'https://neovisionconsulting.blogspot.com/2024/02/b-cm1-78000.html',
  'https://neovisionconsulting.blogspot.com/2024/02/770000.html',
  'https://neovisionconsulting.blogspot.com/2024/02/kripton-pc-hr1000pcocc-hr-2m-45000.html',
  'https://neovisionconsulting.blogspot.com/2024/02/ietf.html',
  'https://neovisionconsulting.blogspot.com/2024/02/to-music-lovers-around-world-and.html',
  'https://neovisionconsulting.blogspot.com/2024/02/pass-labs-is-top-of-line-audio.html',
  'https://neovisionconsulting.blogspot.com/2024/02/la-4-masterclass-pre-amplifier650000_23.html',
  'https://neovisionconsulting.blogspot.com/2024/02/spa-4-masterclass-stereo-power-amplifier.html',
  'https://neovisionconsulting.blogspot.com/2024/02/audiosirtonepcsacd.html',
  'https://neovisionconsulting.blogspot.com/2023/12/7n-5427553p-zonotone-7nps-shupreme1-18m.html',
  'https://neovisionconsulting.blogspot.com/2024/01/blog-post_52.html',
  'https://neovisionconsulting.blogspot.com/2024/02/ac-3ex.html',
  'https://neovisionconsulting.blogspot.com/2024/02/blog-post_32.html',
  'https://neovisionconsulting.blogspot.com/2024/02/rca10m-45000.html',
  'https://neovisionconsulting.blogspot.com/2024/02/triode-luminous84-128700.html',
  'https://neovisionconsulting.blogspot.com/2024/02/2a3.html',
  'https://neovisionconsulting.blogspot.com/2024/01/about-of-luxman-cl1000_31.html',
  'https://neovisionconsulting.blogspot.com/2024/02/aurorasoundhfsa-01am2tech-larson.html',
  'https://neovisionconsulting-blogspot-com.translate.goog/2023/12/aurorasoundhfsa-01-20231213-aab5-3.html?_x_tr_sl=ja&_x_tr_tl=en&_x_tr_hl=ja&_x_tr_pto=wapp',
  'https://neovisionconsulting.blogspot.com/2023/12/aurorasoundhfsa-01-20231213-aab5-3.html',
  'https://neovisionconsulting.blogspot.com/2023/11/blog-post_23.html',
  'https://neovisionconsulting.blogspot.com/2024/02/ibassodac8octa-dacdapdx260socsnapdragon.html',
  'https://neovisionconsulting.blogspot.com/2023/11/usb-dac-vmv-d2r-vs-d400ex-comparison_30.html',
  'https://neovisionconsulting.blogspot.com/2023/11/usb-dacvmv-d2r-vs-d400ex-youtube-vmv.html',
  'https://neovisionconsulting.blogspot.com/2023/12/cardas-hexlink-powercord-hex6-15m.html',
  'https://www.audiostyle.net/archives/sirtone-pwc11008.html',
  'https://neovisionconsulting.blogspot.com/2023/12/mutecref10-nano-2024-20231207.html',
  'https://neovisionconsulting.blogspot.com/2023/10/cayin-n7-dap.html',
  'https://neovisionconsulting.blogspot.com/2023/11/zero-link.html',
  'https://www.youtube.com/results?search_query=SFORZATO%E3%80%80SOULNOTE',
  'https://neovisionconsulting.blogspot.com/2023/11/soulnotezero-link.html',
  'https://neovisionconsulting.blogspot.com/2023/11/sforzatodst-lynx-dst-lanusbzero-link.html',
  'https://neovisionconsulting.blogspot.com/2023/11/usbupnplan-dac-roon_13.html',
  'https://neovisionconsulting.blogspot.com/2023/11/pc-audiolan-dacdiretta.html',
  'https://www.esoteric.jp/jp/product/d1x/feature',
  'https://www.youtube.com/results?search_query=Chord+Electronics+DAV',
  'https://neovisionconsulting.blogspot.com/2023/11/dacfpga-spartan-6-xc6slx75lsilsi.html',
  'https://av.watch.impress.co.jp/docs/news/1547583.html',
  'https://neovisionconsulting.blogspot.com/2023/11/what-is-new-standard-usb4-what-is.html',
  'https://neovisionconsulting.blogspot.com/2023/11/usb4usb.html',
  'https://neovisionconsulting.blogspot.com/2023/11/accuphaseuesugi.html',
  'https://www.youtube.com/results?search_query=Jackie+Evancho',
  'https://www.youtube.com/results?search_query=%E3%82%B5%E3%83%A9%E3%83%BB%E3%82%AA%E3%83%AC%E3%82%A4%E3%83%B3+%E5%90%9B%E3%82%92%E3%81%AE%E3%81%9B%E3%81%A6',
  'https://neovisionconsulting.blogspot.com/2023/11/sayonara-adieu-galaxy-express-999.html',
  'https://neovisionconsulting.blogspot.com/2023/11/lucy-thomas-timeless.html',
  'https://neovisionconsulting.blogspot.com/2023/11/netflix-react-ssr-50-slackreact.html',
  'https://neovisionconsulting.blogspot.com/2023/11/li-50-g5-furutech-fp314ag-15musb-dac.html',
  'https://neovisionconsulting.blogspot.com/2023/04/ntt-ocnwifiyoutube.html',
  'https://neovisionconsulting.blogspot.com/2023/09/ever-solo-dmp-a6-hifi-a6-m2ssd.html',
  'https://neovisionconsulting.blogspot.com/2023/10/20luxmantriode-trxeq7luxman.html',
  'https://neovisionconsulting.blogspot.com/2023/10/saec-stratosphere-pc-triple-cex-rca-15m.html',
  'https://neovisionconsulting.blogspot.com/2023/03/m2tech-larson-a.html',
  'https://amzn.to/luxman/',
  'https://amzn.to/yamaha/',
  'https://neovisionconsulting.blogspot.com/2023/01/2620211215-2000.html',
  'https://amzn.asia/d/5o2gx8Z',
  'https://neovisionconsulting-blogspot-com.translate.goog/2023/04/acoustic-revive-power-reference-triple-c.html?_x_tr_sl=ja&_x_tr_tl=en&_x_tr_hl=ja&_x_tr_pto=wapp',
  'https://neovisionconsulting.blogspot.com/2023/04/acoustic-revive-power-reference-triple-c.html',
  'https://neovisionconsulting.blogspot.com/2022/10/for-checking-audio-sound-quality-power.html',
  'https://neovisionconsulting.blogspot.com/2022/10/oyaidetunamigpx-rv218mpc825.html',
  'https://neovisionconsulting.blogspot.com/2023/04/acoustic-reviveforged-pc-triplec.html',
  'https://www.kripton.jp/fs/kripton/pc-hr1500m-tc',
  'https://neovisionconsulting.blogspot.com/2022/10/blog-post_25.html',
  'https://neovisionconsulting.blogspot.com/2020/08/stella-stereo-power-amplifier-taurus.html',
  'https://neovisionconsulting.blogspot.com/2023/01/if-its-windows-pc-it-can-be-reproduced.html',
  'https://neovisionconsulting.blogspot.com/2023/01/su-g30su-r1000byamp.html',
  'https://neovisionconsulting.blogspot.com/2022/12/i-heard-that-rebecca-quit-hard-rock.html',
  'https://neovisionconsulting.blogspot.com/2022/12/hit-hitaon-ceo.html',
  'https://neovisionconsulting.blogspot.com/2022/11/the-10-most-expensive-and-exuberant.html',
  'https://neovisionconsulting.blogspot.com/2022/11/large-back-loaded-horn-speakers.html',
  'https://neovisionconsulting.blogspot.com/2022/11/blog-post_59.html',
  'https://neovisionconsulting.blogspot.com/2022/11/usb-3031-1115m-5000usb-to-busb-type-c.html',
  'https://neovisionconsulting.blogspot.com/2022/10/165cmamt2wayamtwebatdiolanyoutube.html',
  'https://neovisionconsulting.blogspot.com/2022/10/magico-m9-speakers-cost-over-120.html',
  'https://neovisionconsulting.blogspot.com/2022/10/m9imax40001-imax-dolby-cinema-atmos_30.html',
  'https://neovisionconsulting.blogspot.com/2022/11/monitor-audio-bronze6wa-2-25.html',
  'https://neovisionconsulting-blogspot-com.translate.goog/2022/11/after-replacing-power-cord-between-pc.html?_x_tr_sl=ja&_x_tr_tl=en&_x_tr_hl=ja&_x_tr_pto=wapp',
  'https://neovisionconsulting.blogspot.com/2022/11/7npc-triplec45rca.html',
  'https://neovisionconsulting.blogspot.com/2022/11/blog-post_86.html',
  'https://neovisionconsulting.blogspot.com/2022/11/zonotonepower-cables7n45.html',
  'https://neovisionconsulting.blogspot.com/2022/11/blog-post_18.html',
  'https://neovisionconsulting.blogspot.com/2022/11/furutech-fi50m-ncf-r.html',
  'https://neovisionconsulting.blogspot.com/2022/11/after-replacing-power-cord-between-pc.html',
  'https://neovisionconsulting.blogspot.com/2022/11/q-tpl-2000atz20a15a-tpl-2000atztpl-2000a.html',
  'https://neovisionconsulting-blogspot-com.translate.goog/2022/10/blog-post_51.html?_x_tr_sl=ja&_x_tr_tl=en&_x_tr_hl=ja&_x_tr_pto=wapp',
  'https://neovisionconsulting.blogspot.com/2022/10/blog-post_51.html',
  'https://neovisionconsulting-blogspot-com.translate.goog/2022/10/blog-post_51.html?_x_tr_sl=ja&_x_tr_tl=zh-CN&_x_tr_hl=ja&_x_tr_pto=wapp',
  'https://neovisionconsulting.blogspot.com/2022/09/logicool-21ch-pc-z523bk-pc-z533-120w_19.html',
  'https://neovisionconsulting.blogspot.com/2022/10/audiodesign-amplifier-and-speaker.html',
  'https://neovisionconsulting.blogspot.com/2022/10/tiglon-tpl-2000atztpl-2000atca-18w-hse.html',
  'https://neovisionconsulting.blogspot.com/2022/10/18mtiglonhse-mgl-dfa10-hse18.html',
  'https://www.amazon.co.jp/dp/B00NDRHMQ2/ref=cm_sw_r_awdo_ZJ6PZFAK3JMXJWS5JZKN_0?psc=1',
  'http://www.oyaide.com/ja/products/power_supply/power_cable/tunami_gpx-r_v2',
  'https://neovisionconsulting.blogspot.com/2022/10/for-high-quality-sound-for-surround.html',
  'https://neovisionconsulting.blogspot.com/2022/10/pci-eusb31type-type-c-asm3142-xp-win7-8.html',
  'https://neovisionconsulting.blogspot.com/2022/03/c-1011-p-23-2mor3mor5m-3phigh-class.html',
  'https://neovisionconsulting.blogspot.com/2022/09/blog-post_42.html',
  'https://neovisionconsulting.blogspot.com/2022/09/dragonspeakersystermcfrp-ototenesd.html',
  'https://neovisionconsulting.blogspot.com/2022/09/large-japanese-speaker.html',
  'https://neovisionconsulting.blogspot.com/2022/10/oyaide-ss-47-2m.html',
  'https://neovisionconsulting.blogspot.com/2022/08/englishwe-propose-that-nvidia-amd.html',
  'https://neovisionconsulting.blogspot.com/2021/06/5top.html',
  'https://neovisionconsulting.blogspot.com/2022/08/nvidia-amdavx512full.html',
  'https://neovisionconsulting-blogspot-com.translate.goog/2020/07/mirai-speaker-home-new.html?_x_tr_sl=ja&_x_tr_tl=en&_x_tr_hl=ja&_x_tr_pto=wapp',
  'https://neovisionconsulting-blogspot-com.translate.goog/2022/02/denon-sc-l30.html?_x_tr_sl=ja&_x_tr_tl=en&_x_tr_hl=ja&_x_tr_pto=wapp',
  'https://neovisionconsulting-blogspot-com.translate.goog/2022/05/way.html?_x_tr_sl=ja&_x_tr_tl=en&_x_tr_hl=ja&_x_tr_pto=wapp',
  'https://neovisionconsulting.blogspot.com/2020/07/mirai-speaker-home-new.html',
  'https://neovisionconsulting.blogspot.com/2022/02/denon-sc-l30.html',
  'https://neovisionconsulting.blogspot.com/2022/05/way.html',
  'https://neovisionconsulting.blogspot.com/2022/06/idea-for-successor-to-monitor-audio.html',
  'https://neovisionconsulting.blogspot.com/2022/03/koji-tamaki-orchestra.html',
  'https://neovisionconsulting.blogspot.com/2021/10/denonavav-amplifier-surround.html',
  'https://neovisionconsulting.blogspot.com/2022/03/wir-stellen-ein-modell-vor-das-einen.html',
  'https://neovisionconsulting.blogspot.com/2022/03/introducing-model-that-uses-volume.html',
  'https://neovisionconsulting.blogspot.com/2022/06/tx-na5008english.html',
  'https://neovisionconsulting.blogspot.com/2022/06/av-92-onkyo-tx-nr5007-gold-or-silvertx.html',
  'https://neovisionconsulting.blogspot.com/2022/03/blog-post_23.html',
  'https://neovisionconsulting.blogspot.com/2022/06/tx-na5008.html',
  'https://neovisionconsulting.blogspot.com/2022/05/su-r100020220515.html',
  'https://neovisionconsulting.blogspot.com/2022/06/about-speaker-cables-with-good-sound.html',
  'https://neovisionconsulting.blogspot.com/2022/06/20220608.html',
  'https://neovisionconsulting.blogspot.com/2022/06/made-in-italia-alare-remiga21200.html',
  'https://neovisionconsulting.blogspot.com/2022/03/enya4kjackie-evanchokoujitamakiorchestr.html',
  'https://neovisionconsulting.blogspot.com/2022/05/7.html',
  'https://neovisionconsulting.blogspot.com/2022/06/o-techs-speaker-cables-that-flow-like.html',
  'https://neovisionconsulting.blogspot.com/2022/06/blog-post_63.html',
  'https://neovisionconsulting.blogspot.com/2022/05/zonotone-6nsp-granster-5500-bi-wiring-2.html',
  'https://neovisionconsulting.blogspot.com/2022/05/zonotone-6nsp-granster-5500-beryllium.html',
  'https://neovisionconsulting.blogspot.com/2022/05/canare-4s6g-ofc-bfa-2-2m.html',
  'https://neovisionconsulting.blogspot.com/2022/03/onkodo-mogami-2534-rca-2-03m.html',
  'https://neovisionconsulting.blogspot.com/2022/02/rcausbusbtype-atype-c.html',
  'https://www.amazon.co.jp/s?k=%E3%83%86%E3%82%A3%E3%82%B0%E3%83%AD%E3%83%B3+%E9%9B%BB%E6%BA%90%E3%82%B1%E3%83%BC%E3%83%96%E3%83%AB&i=digital-music&camp=247&creative=1211&linkCode=ur2&linkId=9abeffb74b5dc36950ff7fe1de4f36e2&tag=sastruts-22',
  'https://procable.jp/lan/belden_lan.html',
  'https://neovisionconsulting.blogspot.com/2022/05/pro-cable-usb-typec-printer-usb-dac-top.html',
  'https://neovisionconsulting.blogspot.com/2022/05/prousb-typecusb-dac20cm30cmusb.html',
  'https://neovisionconsulting.blogspot.com/2022/04/usb-dacugreenusb-typecmidiugreen-usb-c.html',
  'https://neovisionconsulting.blogspot.com/2022/03/blog-post_571.html',
  'https://neovisionconsulting.blogspot.com/2022/05/blog-post_83.html',
  'https://neovisionconsulting.blogspot.com/2022/05/monitor-audio-bronze2wawhite.html',
  'https://neovisionconsulting.blogspot.com/2022/03/open-third-eye-awakening-your-higher.html',
  'https://neovisionconsulting.blogspot.com/2022/03/youtube.html',
  'https://neovisionconsulting.blogspot.com/2022/04/ado.html',
  'https://neovisionconsulting.blogspot.com/2022/04/rampow-usb-type-c-to-usb-30-20cmotg.html',
  'https://neovisionconsulting.blogspot.com/2022/03/i-asked-denon-if-there-is-any-plan-to.html',
  'https://neovisionconsulting.blogspot.com/2022/03/denonusbwindows11u-nextcddvddisk.html',
  'https://neovisionconsulting.blogspot.com/2022/03/i-asked-panasonic-technics-questionwhen.html',
  'https://neovisionconsulting.blogspot.com/2022/03/panasonicsu-g30-su-g700m2-su.html',
  'https://neovisionconsulting.blogspot.com/2022/02/uhq-cdmqaalbinonis-adagio-pachelbels.html',
  'https://neovisionconsulting.blogspot.com/2022/03/jbl-quantum-stream.html',
  'https://neovisionconsulting.blogspot.com/2022/03/how-to-build-14000-speakers-for-1300.html',
  'https://neovisionconsulting.blogspot.com/2022/03/presonus-eris-epresonus-eris-e-series.html?m=0',
  'https://www.amazon.co.jp/dp/B0040C1ED6/ref=as_sl_pc_as_ss_li_til?tag=sastruts-22&linkCode=w00&linkId=d05f9aa79c8a56c04667a80e01a6a431&creativeASIN=B0040C1ED6',
  'https://neovisionconsulting.blogspot.com/2021/12/30.html',
  'https://neovisionconsulting.blogspot.com/2022/03/rey-audiodemoyoutube.html',
  'https://neovisionconsulting.blogspot.com/2022/03/electro-voice-patrician-ii-450000011987.html',
  'https://neovisionconsulting.blogspot.com/2022/03/electro-voice-georgian.html',
  'https://neovisionconsulting.blogspot.com/2022/02/21-lr-by-wyvern-audio-24k-by-wyvern.html',
  'https://neovisionconsulting.blogspot.com/2022/02/honkent-600x2-9999-ofc-lr.html',
  'https://neovisionconsulting.blogspot.com/2022/03/a-speech-robot-can-finally-produce-same.html?m=0',
  'https://neovisionconsulting.blogspot.com/2022/02/ifi-audiomqa.html',
  'https://neovisionconsulting.blogspot.com/2022/02/usb-daca80a100a300prousb-dac-to-a300pro.html',
  'https://neovisionconsulting.blogspot.com/2021/11/10-k10s-nekkst-usb-dac-gustard-dac.html',
  'https://neovisionconsulting.blogspot.com/2022/03/pro-shop-by-leroy.html',
  'https://neovisionconsulting.blogspot.com/2021/10/from-now-on-concept-of-audio-system.html',
  'https://neovisionconsulting.blogspot.com/2021/12/usb-daca300pro-jib-2rca-to-2rca-rl.html',
  'https://neovisionconsulting.blogspot.com/2022/01/focalalpha8020cm500002100000.html',
  'https://neovisionconsulting.blogspot.com/2022/01/presonus-eris-e35-presonus-eris-e45-bt.html',
  'https://neovisionconsulting.blogspot.com/2021/10/as-of-october-2021-more-and-more.html',
  'https://neovisionconsulting.blogspot.com/2021/10/202110tvusb-dacnetflixu-nextapplemusic.html',
  'https://neovisionconsulting.blogspot.com/2021/11/blog-post_99.html',
  'https://neovisionconsulting.blogspot.com/2022/02/usbdacfocalalpha80-usb-daca100.html',
  'https://neovisionconsulting.blogspot.com/2022/02/anber-tech-54127-4k60hz-hdmi-71ch.html',
  'https://neovisionconsulting.blogspot.com/2021/12/dacd.html',
  'https://neovisionconsulting.blogspot.com/2022/02/2401exclusive-2401-style-kenrick.html',
  'https://neovisionconsulting.blogspot.com/2022/02/an-idea-for-jbls-new-vertical-double.html',
  'https://neovisionconsulting.blogspot.com/2021/10/4k3bgm4k-relaxing-hawaii-piano-hawaii.html',
  'https://neovisionconsulting.blogspot.com/2021/11/tv.html',
  'https://neovisionconsulting.blogspot.com/2021/12/klipsch-klipsch-is-well-known-speaker.html',
  'https://neovisionconsulting.blogspot.com/2020/07/avalon4500tesseractavalons-tesseract-45.html',
  'https://neovisionconsulting.blogspot.com/2020/07/4500techdasair-force-zerotechdas-air.html',
  'https://neovisionconsulting.blogspot.com/2020/05/focal2m2700grande-utopia-em-evostella.html',
  'https://neovisionconsulting.blogspot.com/2020/06/laser-record-player.html',
  'https://neovisionconsulting.blogspot.com/2021/05/pagode600-edition-mk-ii-hd02mr-finite.html',
  'https://neovisionconsulting.blogspot.com/2020/07/nssd410-296-100200chrome-based.html',
  'https://neovisionconsulting.blogspot.com/2020/06/about-cellulose-nanofiber-new-material_19.html',
  'https://neovisionconsulting.blogspot.com/2020/07/paint-fine-this-is-world-recognized.html',
  'https://neovisionconsulting.blogspot.com/2020/08/30.html',
  'https://www.google.com/search?sxsrf=ALeKk00SRZMKrqJAAi-YCXFWuyqpAK36Vg%3A1602292918979&ei=tgyBX5eqO8ypoATUwp-ACw&q=2021%E5%B9%B4%E6%B3%95%E6%94%B9%E6%AD%A3%E3%80%80%E5%BB%BA%E7%AF%89%E5%9F%BA%E6%BA%96&oq=2021%E5%B9%B4%E6%B3%95%E6%94%B9%E6%AD%A3%E3%80%80%E5%BB%BA%E7%AF%89%E5%9F%BA%E6%BA%96&gs_lcp=CgZwc3ktYWIQAzIFCCEQoAE6BAgjECc6BQgAEM0CUIoPWOYqYJ8uaAFwAHgAgAFeiAGoBpIBAjEwmAEAoAEBqgEHZ3dzLXdpesABAQ&sclient=psy-ab&ved=0ahUKEwiX3Yui7qjsAhXMFIgKHVThB7AQ4dUDCA0&uact=5',
  'https://www.google.com/search?q=%E7%AD%8B%E4%BA%A4%E3%81%84%E3%82%88%E3%82%8A%E5%A4%A7%E3%81%8D%E3%81%AA%E6%A7%8B%E9%80%A0%E5%90%88%E6%9D%BF%E3%81%AE%E3%83%80%E3%82%A4%E3%82%B1%E3%83%B3%E3%83%80%E3%82%A4%E3%83%A9%E3%82%A4%E3%83%88%E3%82%B7%E3%83%BC%E3%82%B8%E3%83%B3%E3%82%B0%E3%83%9C%E3%83%BC%E3%83%89%E3%81%A7%E3%81%99%E3%80%82&sca_esv=9e2784469eca2aa9&sxsrf=ANbL-n6veeMzyfPYGShnbfu3-NV8obONBA%3A1773740353858&ei=QSG5aa6KNO_c2roPlbXq2AI&ved=0ahUKEwjurtzd0aaTAxVvrlYBHZWaGisQ4dUDCBE&uact=5&oq=%E7%AD%8B%E4%BA%A4%E3%81%84%E3%82%88%E3%82%8A%E5%A4%A7%E3%81%8D%E3%81%AA%E6%A7%8B%E9%80%A0%E5%90%88%E6%9D%BF%E3%81%AE%E3%83%80%E3%82%A4%E3%82%B1%E3%83%B3%E3%83%80%E3%82%A4%E3%83%A9%E3%82%A4%E3%83%88%E3%82%B7%E3%83%BC%E3%82%B8%E3%83%B3%E3%82%B0%E3%83%9C%E3%83%BC%E3%83%89%E3%81%A7%E3%81%99%E3%80%82&gs_lp=Egxnd3Mtd2l6LXNlcnAiY-eti-S6pOOBhOOCiOOCiuWkp-OBjeOBquani-mAoOWQiOadv-OBruODgOOCpOOCseODs-ODgOOCpOODqeOCpOODiOOCt-ODvOOCuOODs-OCsOODnOODvOODieOBp-OBmeOAgjIFEAAY7wUyCBAAGIAEGKIEMgUQABjvBTIIEAAYgAQYogQyBRAAGO8FSLwDUABYAHAAeACQAQCYAZ0BoAGdAaoBAzAuMbgBA8gBAPgBAvgBAZgCAaACogGYAwCSBwMwLjGgB4UDsgcDMC4xuAeiAcIHAzItMcgHA4AIAA&sclient=gws-wiz-serp',
  'https://neovisionconsulting.blogspot.com/2020/07/blog-post_40.html',
  'https://www.google.com/search?q=%E3%83%A4%E3%83%99%E3%83%9B%E3%83%BC%E3%83%A0+%E9%95%B7%E5%B4%8E+%E3%83%9B%E3%82%A6%E9%85%B8%E6%B0%B4+%E9%AB%98%E8%80%90%E9%9C%87%E6%80%A7+%E8%80%90%E9%9C%87%E3%83%9C%E3%83%BC%E3%83%89+%E3%83%80%E3%82%A4%E3%83%A9%E3%82%A4%E3%83%88%E5%B7%A5%E6%B3%95&sca_esv=82ec823d9eac6353&biw=949&bih=900&sxsrf=ANbL-n6Hqg1XVbluoXV8ODGpm7tWVdBSUw%3A1773815024119&ei=8ES6acPxBtzj2roP1sCx-A4&ved=0ahUKEwjDqaPz56iTAxXcsVYBHVZgDO8Q4dUDCBE&uact=5&oq=%E3%83%A4%E3%83%99%E3%83%9B%E3%83%BC%E3%83%A0+%E9%95%B7%E5%B4%8E+%E3%83%9B%E3%82%A6%E9%85%B8%E6%B0%B4+%E9%AB%98%E8%80%90%E9%9C%87%E6%80%A7+%E8%80%90%E9%9C%87%E3%83%9C%E3%83%BC%E3%83%89+%E3%83%80%E3%82%A4%E3%83%A9%E3%82%A4%E3%83%88%E5%B7%A5%E6%B3%95&gs_lp=Egxnd3Mtd2l6LXNlcnAiVuODpOODmeODm-ODvOODoCDplbfltI4g44Ob44Km6YW45rC0IOmrmOiAkOmch-aApyDogJDpnIfjg5zjg7zjg4kg44OA44Kk44Op44Kk44OI5bel5rOVSL0LUABYqgVwAHgBkAEAmAGQAaAB_QGqAQMwLjK4AQPIAQD4AQGYAgCgAgCYAwCSBwCgB8YFsgcAuAcAwgcAyAcAgAgA&sclient=gws-wiz-serp',
  'https://neovisionconsulting.blogspot.com/2020/10/blog-post_8.html',
  'https://neovisionconsulting.blogspot.com/2020/10/blog-post_10.html',
  'https://neovisionconsulting.blogspot.com/2021/09/4jbl-krs-tunes-4-way-multi-jbl-class-d.html',
  'https://neovisionconsulting.blogspot.com/2021/09/jbl-c35-krs-new-repro-jbl-c35-fairfield.html',
  'https://www.youtube.com/playlist?list=PLMKeU44Jcmplf72oDMDJ6ZZY9SJBW6UwX',
  'https://neovisionconsulting.blogspot.com/2020/06/boxjbl-remove-unit-from-speaker-box-and.html',
  'https://neovisionconsulting.blogspot.com/2020/03/b-802-d3-constellation-audio-pictor.html',
  'https://neovisionconsulting.blogspot.com/2020/10/jazzvocalsaec.html',
  'https://neovisionconsulting.blogspot.com/2021/12/1-by.html',
  'https://neovisionconsulting.blogspot.com/2020/06/111204-jackie-evanchotv.html',
  'https://neovisionconsulting.blogspot.com/2022/07/british-audio-wharfedale-monitor-audio.html',
  'https://neovisionconsulting.blogspot.com/2021/09/i-would-like-to-aim-to-be-large-scale.html'
];

// ==== HELPERS ======================================================
function is_video_host($url) {
  return preg_match('#(youtube\.com|youtu\.be|facebook\.com/reel|facebook\.com/watch|fb\.watch|vimeo\.com|nicovideo\.jp|tiktok\.com|drive\.google\.com)#i', $url);
}
function source_name($url) {
  if (preg_match('#youtube\.com|youtu\.be#i', $url)) return 'YouTube';
  if (preg_match('#facebook\.com|fb\.watch#i', $url)) return 'Facebook';
  if (preg_match('#drive\.google\.com#i', $url)) return 'Drive';
  if (preg_match('#vimeo\.com#i', $url)) return 'Vimeo';
  if (preg_match('#nicovideo\.jp#i', $url)) return 'Niconico';
  if (preg_match('#tiktok\.com#i', $url)) return 'TikTok';
  return 'Video';
}
function extract_yt_id($url) {
  $patterns = [
    '#youtu\.be/([a-zA-Z0-9_-]{11})#',
    '#[?&]v=([a-zA-Z0-9_-]{11})#',
    '#/embed/([a-zA-Z0-9_-]{11})#',
    '#/shorts/([a-zA-Z0-9_-]{11})#',
  ];
  foreach ($patterns as $p) {
    if (preg_match($p, $url, $m)) return $m[1];
  }
  return null;
}
function fetch_url($url, $timeout = 4) {
  $ctx = stream_context_create([
    'http' => [
      'timeout' => $timeout,
      'user_agent' => 'Mozilla/5.0 (compatible; AudiocafeBot/1.0)',
      'follow_location' => 1, 'max_redirects' => 3, 'ignore_errors' => true,
    ],
    'https' => [
      'timeout' => $timeout,
      'user_agent' => 'Mozilla/5.0 (compatible; AudiocafeBot/1.0)',
      'follow_location' => 1, 'max_redirects' => 3, 'ignore_errors' => true,
    ],
  ]);
  $data = @file_get_contents($url, false, $ctx);
  return $data ?: '';
}

function extract_from_html($html, $base_url) {
  $result = ['links' => [], 'images' => [], 'title' => null];
  if (!$html) return $result;
  if (preg_match('#<title[^>]*>([^<]{1,200})</title>#i', $html, $m)) {
    $t = trim(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'));
    $t = preg_replace('#\s*[-|]\s*(?:YouTube|Facebook|Ameba|Ameblo).*$#i', '', $t);
    if ($t) $result['title'] = $t;
  }
  if (preg_match_all('#<a[^>]+href=["\']([^"\']+)["\'][^>]*>(.*?)</a>#is', $html, $matches, PREG_SET_ORDER)) {
    foreach ($matches as $m) {
      $href = trim($m[1]);
      $text = trim(strip_tags($m[2]));
      $text = preg_replace('/\s+/', ' ', $text);
      if (!$href || $href[0] === '#' || stripos($href, 'javascript:') === 0) continue;
      if (!preg_match('#^https?://#i', $href)) {
        if (strpos($href, '//') === 0) $href = 'https:' . $href;
        elseif ($href[0] === '/') {
          if (preg_match('#^(https?://[^/]+)#i', $base_url, $bm)) $href = $bm[1] . $href;
          else continue;
        } else continue;
      }
      $result['links'][] = ['url' => $href, 'text' => $text ?: $href];
    }
  }
  if (preg_match_all('#<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)["\']#i', $html, $ms, PREG_SET_ORDER)) {
    foreach ($ms as $m) {
      $src = trim($m[1]);
      if ($src) $result['images'][] = ['src' => $src, 'alt' => ''];
    }
  }
  if (preg_match_all('#<img[^>]+src=["\']([^"\']+)["\'][^>]*(?:alt=["\']([^"\']*)["\'])?[^>]*>#i', $html, $ms, PREG_SET_ORDER)) {
    foreach ($ms as $m) {
      $src = trim($m[1]);
      $alt = isset($m[2]) ? trim($m[2]) : '';
      if (!$src || stripos($src, 'data:') === 0) continue;
      if (!preg_match('#^https?://#i', $src)) {
        if (strpos($src, '//') === 0) $src = 'https:' . $src;
        elseif ($src[0] === '/' && preg_match('#^(https?://[^/]+)#i', $base_url, $bm)) $src = $bm[1] . $src;
        else continue;
      }
      if (preg_match('#(icon|logo|sprite|favicon|emoji|avatar|thumb_)#i', $src)) continue;
      $result['images'][] = ['src' => $src, 'alt' => $alt];
    }
  }
  return $result;
}

function build_lists($seed_urls) {
  $cache_file = sys_get_temp_dir() . '/audiocafe_lists_cache.json';
  $cache_ttl = 86400;
  if (is_file($cache_file) && (time() - filemtime($cache_file)) < $cache_ttl) {
    $cached = @json_decode(@file_get_contents($cache_file), true);
    if ($cached) return $cached;
  }
  $text_links = []; $video_links = []; $photos = [];
  $seen_text = []; $seen_video = []; $seen_img = [];
  foreach ($seed_urls as $url) {
    if (!$url) continue;
    if (is_video_host($url)) {
      if (!isset($seen_video[$url])) {
        $seen_video[$url] = true;
        $video_links[] = ['url' => $url, 'title' => $url];
      }
    }
  }
  $fetched_count = 0;
  $max_fetches = 30;
  foreach ($seed_urls as $url) {
    if ($fetched_count >= $max_fetches) break;
    if (is_video_host($url)) continue;
    if (!preg_match('#^https?://#i', $url)) continue;
    $html = fetch_url($url, 4);
    if (!$html) continue;
    $fetched_count++;
    $data = extract_from_html($html, $url);
    $page_title = $data['title'] ?: $url;
    if (!isset($seen_text[$url])) {
      $seen_text[$url] = true;
      $text_links[] = ['url' => $url, 'title' => $page_title];
    }
    foreach ($data['links'] as $link) {
      $u = $link['url'];
      if (is_video_host($u)) {
        if (!isset($seen_video[$u])) {
          $seen_video[$u] = true;
          $video_links[] = ['url' => $u, 'title' => $link['text'] ?: $page_title];
        }
      }
    }
    $img_count = 0;
    foreach ($data['images'] as $img) {
      if ($img_count >= 3) break;
      $src = $img['src'];
      if (isset($seen_img[$src])) continue;
      $seen_img[$src] = true;
      $photos[] = ['src' => $src, 'alt' => $img['alt'] ?: $page_title];
      $img_count++;
    }
  }
  foreach ($seed_urls as $url) {
    if (is_video_host($url)) continue;
    if (!isset($seen_text[$url]) && preg_match('#^https?://#i', $url)) {
      $seen_text[$url] = true;
      $text_links[] = ['url' => $url, 'title' => $url];
    }
  }
  $result = ['text_links' => $text_links, 'video_links' => $video_links, 'photos' => $photos];
  @file_put_contents($cache_file, json_encode($result, JSON_UNESCAPED_UNICODE));
  return $result;
}

// LISTは翻訳モードの時のみ構築
if ($is_translate_mode || $is_mixlist) {
  // BUG修正: $is_mixlist（日本語含む）の場合も $lists / $SUMMARY_LIST を必ず定義する
  $cache_file = sys_get_temp_dir() . '/audiocafe_lists_cache.json';
  $cache_ttl = 86400;
  $cache_valid = (is_file($cache_file) && (time() - filemtime($cache_file)) < $cache_ttl);

  // ローディング処理:
  //   1. キャッシュがない & build=1が未指定 → ローディング画面表示
  //   2. キャッシュがない & build=1 → 実際にビルド実行（ユーザーにはバックグラウンド）
  //   3. キャッシュがある → 即表示

  if (!$cache_valid && !isset($_GET['build']) && !$is_mixlist) {
    // ローディング画面表示モード（mixlist時はローディングなし）
    $show_loading = true;
  } else {
    $show_loading = false;
    $lists = build_lists($SEED_URLS);
    // 言語カード＆/top要約LIST用: 主要7カ国（USA,JAPAN,IRAN,IRAQ,RUSSIA,CHINA,KOREA）
    // ルートの言語カード（英語〜韓国語）の英語・日本語文章を省略なしで全文埋め込み
    // ===== 自動生成: JSの L[] 配列からSUMMARY_LISTを構築 =====
    // L[] を1箇所修正するだけで mixlist にも自動反映される
    $SUMMARY_LIST = (function() {
      $self = file_get_contents(__FILE__);
      // var L=[...]; ブロックを行頭アンカーで抽出（PHPコード内のL[]と混同しない）
      if (!preg_match('/^var L=\[$(.*?)^\];$/ms', $self, $m)) return [];
      $raw = '[' . $m[1] . ']';
      // JSのUnicodeエスケープをデコード
      $raw = preg_replace_callback('/\\\\u([0-9a-fA-F]{4})/', function($u){ return mb_convert_encoding(pack('H*', $u[1]), 'UTF-8', 'UTF-16BE'); }, $raw);
      // JS文字列の \n → 実改行（JSON非互換な生の\nを変換）
      // cardLinks配列をJSON互換に変換するためにJS→JSON変換
      // JSオブジェクトキーにクォートを追加: g: → "g":
      $raw = preg_replace('/\b(g|n|t|a|r|c|d|p|fc|bioScroll|cardLinks|href|label)\s*:/', '"$1":', $raw);
      // bioScroll:1 はJSONのtrue相当だがそのまま数値として扱う
      // 末尾カンマ除去（JSON非互換）
      $raw = preg_replace('/,\s*([\]}])/', '$1', $raw);
      $cards = json_decode($raw, true);
      if (!is_array($cards)) return [];
      $out = [];
      foreach ($cards as $card) {
        $c_val = isset($card['c']) ? $card['c'] : '';
        $d_val = isset($card['d']) ? $card['d'] : '';
        $a_val = isset($card['a']) ? $card['a'] : '';
        $g_val = isset($card['g']) ? $card['g'] : '';
        // c か d が実質的なコンテンツ（短い国名だけでなく長文）を持つカードのみ
        if (mb_strlen($c_val) < 30 && mb_strlen($d_val) < 30) continue;
        $links = [];
        if (!empty($card['cardLinks']) && is_array($card['cardLinks'])) {
          foreach ($card['cardLinks'] as $lk) {
            if (!empty($lk['href'])) {
              $links[] = ['href' => $lk['href'], 'label' => isset($lk['label']) ? $lk['label'] : $lk['href']];
            }
          }
        }
        $fc_val = isset($card['fc']) ? $card['fc'] : 'un';
        $out[] = ['g' => $g_val, 'a' => $a_val, 'fc' => $fc_val, 'title_en' => $c_val, 'title_ja' => $d_val, 'links' => $links];
      }
      return $out;
    })();
    if (!is_array($SUMMARY_LIST)) { $SUMMARY_LIST = []; }
  }
} else {
  $show_loading = false;
}
?>
<?php if ($is_cards_mode): ?>
<!DOCTYPE html>
<html lang="ja">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>AUDIOCAFE | World — Select Your Language</title>
<meta name="description" content="Translate audiocafe.tokyo into any of the world's languages via Google Translate.">
<link rel="icon" href="/images/audiocafe-logo-wordmark.svg" type="image/svg+xml">
<style>
*,*::before,*::after{margin:0;padding:0;box-sizing:border-box}
/* 高解像度・高品質レンダリング */
html{-webkit-font-smoothing:antialiased;-moz-osx-font-smoothing:grayscale;text-rendering:optimizeLegibility;font-feature-settings:"kern" 1}
img{image-rendering:-webkit-optimize-contrast;image-rendering:crisp-edges}
canvas{image-rendering:pixelated}
:root{--bg:#000;--surface:rgba(15,23,42,.52);--border:rgba(255,255,255,.06);--border-hover:rgba(34,211,238,.3);--text:#e2e8f0;--text-dim:#94a3b8;--text-muted:#64748b;--cyan:#22d3ee;--cyan-glow:rgba(34,211,238,.15)}
html{scroll-behavior:smooth}
body{background:var(--bg);color:var(--text);font-family:'Segoe UI',system-ui,-apple-system,sans-serif;min-height:100vh;display:flex;flex-direction:column}
::selection{background:var(--cyan-glow);color:#fff}


.header{position:relative;overflow:hidden;text-align:center;padding:1.5rem 1rem 2rem}
.header::before{content:none;display:none}
@keyframes logoGradientLR{0%{background-position:0% 50%}100%{background-position:100% 50%}}.logo{display:inline-block;font-size:clamp(2.5rem,6vw,3.8rem);font-weight:900;letter-spacing:-.02em;opacity:.62;background:linear-gradient(90deg,rgba(99,102,241,.88) 0%,rgba(37,99,235,.88) 10%,rgba(34,197,94,.88) 20%,rgba(132,204,22,.88) 30%,rgba(250,204,21,.88) 40%,rgba(249,115,22,.88) 50%,rgba(255,20,147,.88) 60%,rgba(239,68,68,.88) 70%,rgba(192,38,211,.88) 80%,rgba(124,58,237,.88) 90%,rgba(99,102,241,.88) 100%);background-size:400% 100%;animation:logoGradientLR 20s ease-in-out infinite;-webkit-background-clip:text;background-clip:text;color:transparent;text-decoration:none;transition:opacity .2s,filter .2s;filter:drop-shadow(0 2px 14px rgba(0,0,0,.55)) drop-shadow(0 0 28px rgba(0,0,0,.35))}
.logo:hover{opacity:.82;filter:drop-shadow(0 3px 18px rgba(0,0,0,.6)) drop-shadow(0 0 32px rgba(34,211,238,.15))}
.subtitle{margin-top:.5rem;font-size:clamp(.95rem,2vw,1.25rem);color:var(--text-dim);font-weight:500}
.note{margin-top:.5rem;font-size:.8rem;color:var(--text-muted);max-width:36rem;margin-left:auto;margin-right:auto;line-height:1.6}
.search-wrap{position:relative;max-width:26rem;margin:1.5rem auto 0}
.search-icon{position:absolute;left:.9rem;top:50%;transform:translateY(-50%);width:1.1rem;height:1.1rem;color:var(--text-muted);pointer-events:none}
.search{width:100%;padding:.7rem 1rem .7rem 2.6rem;border-radius:9999px;border:1px solid rgba(255,255,255,.1);background:rgba(255,255,255,.05);color:#fff;font-size:.875rem;outline:none;backdrop-filter:blur(12px);transition:border-color .2s,box-shadow .2s}
.search::placeholder{color:var(--text-muted)}
.search:focus{border-color:rgba(34,211,238,.5);box-shadow:0 0 0 3px rgba(34,211,238,.12)}
.pills{display:flex;flex-wrap:wrap;justify-content:center;gap:.4rem;margin-top:1.2rem;padding:0 .5rem}
.pill{border:none;border-radius:9999px;padding:.45rem 1.05rem;font-size:.95rem;font-weight:700;cursor:pointer;transition:all .2s;background:rgba(255,255,255,.05);color:#fff}
.pill:hover{background:rgba(255,255,255,.1);color:var(--text-dim)}
.pill.active{background:var(--cyan-glow);color:var(--cyan);box-shadow:inset 0 0 0 1px rgba(34,211,238,.4)}
.main{max-width:76rem;margin:0 auto;padding:1rem 1rem 4rem;width:100%;flex:1;min-width:0}
.region-section{margin-bottom:2.5rem}
.region-title{font-size:2rem;font-weight:700;color:#fff;margin-bottom:1.2rem;letter-spacing:.03em}
.region-count{font-size:1rem;font-weight:400;color:var(--text-muted);margin-left:.5rem}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,158px),1fr));gap:.65rem}
@media(min-width:640px){.grid{grid-template-columns:repeat(auto-fill,minmax(min(100%,172px),1fr));gap:.7rem}}
@media(min-width:1024px){.grid{grid-template-columns:repeat(auto-fill,minmax(min(100%,182px),1fr));gap:.75rem}}
.card{display:flex;flex-direction:column;align-items:stretch;gap:.35rem;padding:1rem .55rem;border-radius:.75rem;border:1px solid var(--border);background:var(--surface);backdrop-filter:blur(6px);text-decoration:none;text-align:center;transition:transform .18s,border-color .18s,background .18s,box-shadow .18s;cursor:pointer;width:100%;min-width:0;max-width:100%;box-sizing:border-box}
.card:hover{transform:scale(1.03);border-color:var(--border-hover);background:rgba(255,255,255,.07);box-shadow:0 8px 24px rgba(34,211,238,.06)}
.card-flag{width:60px;height:40px;object-fit:cover;border-radius:4px;box-shadow:0 2px 8px rgba(0,0,0,.3);transition:transform .18s;image-rendering:-webkit-optimize-contrast;image-rendering:auto;align-self:center;flex-shrink:0}
.card:hover .card-flag{transform:scale(1.1)}
.card-code{display:block;font-size:.95rem;font-weight:800;letter-spacing:.08em;color:var(--cyan);transition:color .18s;align-self:center;max-width:100%;text-align:center !important;width:100%}
.card:hover .card-code{color:#67e8f9}
.card-native{display:block;font-size:.95rem;font-weight:600;color:rgba(255,255,255,.9);align-self:center;max-width:100%;text-align:center !important;width:100%}
.card:hover .card-native{color:#fff}
.card-en{display:block;font-size:1.0rem;font-weight:600;color:rgba(255,255,255,.9);word-break:break-word;overflow-wrap:anywhere;line-height:1.4;align-self:center;max-width:100%;min-width:0;text-align:center !important;width:100%}
.card:hover .card-en{color:#fff}
.card-country{display:block;font-size:1.0rem;font-weight:500;color:rgba(255,255,255,.92);word-break:break-word;overflow-wrap:anywhere;line-height:1.45;text-align:center !important;max-width:100%;min-width:0;width:100%;padding:.4rem .35rem;margin:0;box-sizing:border-box;border-radius:.4rem;background:rgba(0,0,0,.14);max-height:min(42vh,16rem);overflow-y:auto;-webkit-overflow-scrolling:touch;overscroll-behavior:contain}
.card:hover .card-country{color:#fff}
.card-country+.card-country{margin-top:.2rem}
/* サブラベル（IRAQカード等: ネイティブ語名の直後に表示する行） */
.card-sublabel{display:block;font-size:.85rem;font-weight:600;color:rgba(255,255,255,.78);letter-spacing:.04em;line-height:1.5;max-width:100%;text-align:center !important;width:100%}
.card:hover .card-sublabel{color:rgba(255,255,255,.95)}
/* bioScroll カードの英語長文: 左右スクロール */
.card-en-scroll{
  display:block;
  white-space:normal;
  word-break:break-word;
  overflow-wrap:anywhere;
  overflow-x:hidden;
  overflow-y:auto;
  font-size:inherit;
}
.card-en-scroll::-webkit-scrollbar{height:7px}
.card-en-scroll::-webkit-scrollbar-thumb{background:rgba(34,211,238,.5);border-radius:4px}
.card-en-scroll::-webkit-scrollbar-thumb:hover{background:rgba(34,211,238,.85)}
.card-en-scroll::-webkit-scrollbar-track{background:rgba(255,255,255,.05);border-radius:4px}
.card--bio-scroll .card-en{
  white-space:normal;
  word-break:break-word;
  overflow-wrap:anywhere;
  overflow-x:hidden;
  overflow-y:auto;
  font-size:inherit;
}
.card--bio-scroll .card-jp-bio{
  max-height:min(34vh,15rem);
  overflow-y:auto;
  -webkit-overflow-scrolling:touch;
  overscroll-behavior:contain;
  width:100%;
  display:flex;
  flex-direction:column;
  gap:.2rem;
}
.card--bio-scroll .card-jp-bio .card-country{max-height:none}
.card{align-self:stretch}
.card:focus-visible{outline:2px solid rgba(34,211,238,.75);outline-offset:2px}
.card-exlink{display:block;margin-top:.35rem;padding:.38rem .45rem;font-size:.95rem;font-weight:700;color:#67e8f9;line-height:1.35;word-break:break-all;text-align:center;text-decoration:none;border-radius:.4rem;border:1px solid rgba(34,211,238,.28);background:rgba(0,0,0,.16);cursor:pointer;transition:border-color .15s,color .15s,background .15s}
.card-exlink:hover,.card-exlink:focus-visible{color:#fff;border-color:rgba(34,211,238,.55);background:rgba(34,211,238,.1);outline:none}
.ac-nav-modal__extra{display:flex;flex-direction:column;gap:.5rem;margin-top:.25rem;padding-top:.75rem;border-top:1px solid rgba(148,163,184,.22)}
.ac-nav-modal__extra-caption{font-size:.76rem;color:#94a3b8;line-height:1.45;margin:0 0 .15rem}
.empty{text-align:center;padding:4rem 1rem;color:var(--text-muted);font-size:1rem}
.footer{border-top:1px solid rgba(255,255,255,.05);padding:1.5rem 1rem;text-align:center;font-size:.7rem;color:var(--text-muted);line-height:1.7}
.footer a{color:var(--text-dim);text-decoration:none;transition:color .2s}
.footer a:hover{color:#fff}

.ac-nav-modal{position:fixed;inset:0;z-index:2000;display:none;align-items:center;justify-content:center;padding:max(.75rem,env(safe-area-inset-bottom));box-sizing:border-box}
.ac-nav-modal.is-open{display:flex}
.ac-nav-modal__backdrop{position:absolute;inset:0;background:rgba(0,0,0,.68);backdrop-filter:blur(5px);-webkit-backdrop-filter:blur(5px)}
.ac-nav-modal__box{position:relative;z-index:1;width:min(100%,460px);max-height:min(92vh,38rem);display:flex;flex-direction:column;padding:0;overflow:hidden;border-radius:16px;background:rgba(15,23,42,.98);border:1px solid rgba(34,211,238,.5);box-shadow:0 24px 64px rgba(0,0,0,.55)}
.ac-nav-modal__scroll{flex:1 1 auto;min-height:0;max-height:min(88vh,36rem);overflow-y:auto;overflow-x:hidden;-webkit-overflow-scrolling:touch;overscroll-behavior:contain;padding:1.35rem 1.15rem 1.25rem}
.ac-nav-modal__scroll:focus-within{outline:none}
.ac-nav-modal__title{font-size:clamp(.9rem,2.2vw,1.02rem);font-weight:800;color:#f8fafc;line-height:1.55;margin:0 0 .45rem}
.ac-nav-modal__hint{font-size:.78rem;color:#94a3b8;margin:0 0 1rem;line-height:1.45}
.ac-nav-modal__btns{display:flex;flex-direction:column;gap:.55rem}
.ac-nav-modal__btn{display:block;width:100%;padding:.68rem .9rem;border-radius:12px;border:1px solid rgba(148,163,184,.38);background:rgba(255,255,255,.07);color:#e2e8f0;font-size:.86rem;font-weight:700;cursor:pointer;text-align:center;line-height:1.4}
.ac-nav-modal__btn:hover,.ac-nav-modal__btn:focus-visible{border-color:rgba(34,211,238,.6);background:rgba(34,211,238,.14);outline:none}
.ac-nav-modal__btn--primary{border-color:rgba(34,211,238,.55)}
.site-nav-wrap .sn-title{display:block;font-weight:700;color:var(--text-dim);margin-bottom:.4rem;font-size:.62rem;letter-spacing:.12em;text-transform:uppercase}
.site-nav-rows{display:flex;flex-direction:column;gap:.35rem;align-items:center}
.site-nav-row{display:flex;flex-wrap:wrap;gap:.35rem .6rem;justify-content:center;align-items:center}
.site-nav-row .sn-d{font-weight:600;color:rgba(255,255,255,.85);font-size:.72rem}
.site-nav-row a{color:var(--cyan);text-decoration:none}
.site-nav-row a:hover{text-decoration:underline}
.site-nav-row .sn-sep{color:var(--text-muted);opacity:.45}
body>.site-nav-wrap .sn-title,body>.site-nav-wrap .sn-d,body>.site-nav-wrap a,body>.site-nav-wrap .sn-sep,body>.site-nav-wrap table,body>.site-nav-wrap th,body>.site-nav-wrap td{text-shadow:0 1px 3px rgba(0,0,0,.9),0 0 18px rgba(0,0,0,.65)}


/* background YouTube search playlist */
.yt-bg-outer{position:fixed;inset:0;z-index:0;pointer-events:none;overflow:hidden;background:#000}
.yt-bg-outer iframe{position:absolute;top:50%;left:50%;width:100vw;height:56.25vw;min-height:100vh;min-width:177.77vh;transform:translate(-50%,-50%);border:0;opacity:1}
body:not(.yt-bg-ready) .yt-bg-outer{opacity:1;visibility:visible}
body.yt-bg-ready .yt-bg-outer{opacity:1;visibility:visible;transition:opacity .35s ease}
body>.site-nav-wrap{position:relative;z-index:1;background:transparent!important;backdrop-filter:none!important;-webkit-backdrop-filter:none!important}
body>header,body>main,body>footer{position:relative;z-index:1;background:transparent!important;backdrop-filter:none!important;-webkit-backdrop-filter:none!important}
.header .subtitle,.header .note,.region-title,.region-count{text-shadow:0 1px 3px rgba(0,0,0,.85),0 0 24px rgba(0,0,0,.55)}
.footer,.footer a{text-shadow:0 1px 2px rgba(0,0,0,.75)}
/* Google公式翻訳ウィジェットのバナーを非表示にしてカスタムパネルが常に最前面に */
.goog-te-banner-frame{display:none!important}
.goog-te-gadget{font-size:0!important;color:transparent!important}
.goog-te-gadget a{display:none!important}
body{top:0!important}
.yt-bg-vol-wrap{position:fixed;top:1rem;right:1rem;z-index:2147483647;display:flex;align-items:center;gap:.75rem;padding:.65rem 1rem;box-sizing:border-box;width:min(90vw,420px);max-width:100%;max-height:calc(100vh - 2rem);max-height:calc(100dvh - 2rem);overflow-y:auto;overflow-x:hidden;background:rgba(15,23,42,.92);border:1px solid rgba(34,211,238,.28);border-radius:14px;box-shadow:0 10px 36px rgba(0,0,0,.4);backdrop-filter:blur(10px);-webkit-overflow-scrolling:touch;overscroll-behavior:contain}
/* CLOSEボタン行を sticky 化して常時パネル内最上部に表示 */
.yt-bg-vol-wrap .yt-close-row{position:sticky;top:-.65rem;margin-top:-.65rem;margin-left:-1rem;margin-right:-1rem;padding:.55rem 1rem .35rem;background:linear-gradient(180deg,rgba(15,23,42,.98) 0%,rgba(15,23,42,.95) 75%,rgba(15,23,42,0) 100%);z-index:10;display:flex;align-items:center;justify-content:flex-end;width:auto;flex-basis:100%;gap:.6rem}
/* 横向きスマホ等の極端に低い画面用 */
@media (max-height:480px){
  .yt-bg-vol-wrap{padding:.45rem .75rem;gap:.4rem}
  .yt-bg-vol-wrap .yt-close-row{margin-top:-.45rem;margin-left:-.75rem;margin-right:-.75rem;padding:.4rem .75rem .25rem;top:-.45rem}
}
.yt-bg-vol-wrap label{font-size:clamp(0.7rem, 2vw, 0.875rem);font-weight:700;color:#e2e8f0;letter-spacing:.02em}
.yt-bg-vol-wrap input[type=range]{width:min(100%,min(200px,35vw));height:12px;accent-color:#22d3ee;cursor:pointer}
.yt-bg-vol-wrap{flex-wrap:wrap}
.yt-bg-theme{font-size:.82rem;font-weight:700;color:#94a3b8;letter-spacing:.02em;margin-right:.15rem;display:flex;align-items:center;gap:.35rem;flex-wrap:wrap;max-width:100%}
.yt-bg-name-en{font-weight:600;color:#cbd5e1;letter-spacing:.06em;text-transform:uppercase;font-size:.78rem}
.yt-bg-name-sep{opacity:.45;font-weight:400}
.yt-bg-search-row{width:100%;flex-basis:100%;display:flex;flex-wrap:wrap;align-items:center;gap:.5rem .65rem;margin-top:.35rem;padding-top:.55rem;border-top:1px solid rgba(148,163,184,.25)}
.yt-bg-search-row label{font-size:.78rem;font-weight:700;color:#cbd5e1;white-space:nowrap}
.yt-bg-search-row input[type=search]{flex:1 1 0;min-width:0;max-width:100%;padding:.45rem .65rem;border-radius:10px;border:1px solid rgba(34,211,238,.35);background:rgba(15,23,42,.85);color:#f1f5f9;font-size:.82rem}
.yt-bg-search-row .yt-bg-btn{font-size:.78rem;font-weight:700;padding:.45rem .85rem;border-radius:10px;border:1px solid rgba(34,211,238,.45);background:linear-gradient(180deg,rgba(34,211,238,.22),rgba(15,23,42,.9));color:#e0f2fe;cursor:pointer}
.yt-bg-search-row .yt-bg-btn:hover{border-color:rgba(34,211,238,.75);background:linear-gradient(180deg,rgba(34,211,238,.35),rgba(15,23,42,.95))}
.yt-bg-ctrl-row{display:flex;align-items:center;gap:.4rem;flex-wrap:wrap;margin-left:.15rem}
.yt-bg-mini-btn{font-size:.72rem;font-weight:700;padding:.4rem .72rem;border-radius:9px;border:1px solid rgba(34,211,238,.42);background:rgba(15,23,42,.55);color:#e0f2fe;cursor:pointer;transition:border-color .15s,background .15s,color .15s}
.yt-bg-mini-btn:hover{border-color:rgba(34,211,238,.75);background:rgba(34,211,238,.18);color:#fff}
.yt-bg-mini-btn[aria-pressed="true"]{border-color:rgba(34,211,238,.9);background:rgba(34,211,238,.28);color:#fff;box-shadow:inset 0 0 0 1px rgba(255,255,255,.12)}
.yt-series-btn{display:inline-flex;align-items:center;user-select:none;-webkit-user-select:none;white-space:nowrap;max-width:100%;overflow:visible;box-sizing:border-box}
/* ボタン群は「シリーズ」ラベルの下に行幅いっぱいで配置し、安定した可用幅を確保する */
#ytSeriesBtns{display:flex;flex-wrap:wrap;gap:.35rem .4rem;align-items:flex-start;flex:1 1 100%;min-width:0;width:100%}
/* タイトルが1行に収まりきらないボタンは行幅いっぱい(フル行)に広げてから
   JS でフォントサイズだけを自動縮小する（文字の切り捨ては行わない） */
#ytSeriesBtns .yt-series-btn.yt-fit-full{flex:1 1 100%;max-width:100%;justify-content:flex-start}
/* 最終手段: 下限フォントでも1行に入らない極端なタイトルだけ折り返して全文表示（クリップ回避） */
#ytSeriesBtns .yt-series-btn.yt-fit-wrap{align-items:flex-start}
#ytSeriesBtns .yt-series-btn.yt-fit-wrap .yt-series-label{white-space:normal;word-break:break-word;overflow-wrap:anywhere}
.yt-series-label{user-select:text;-webkit-user-select:text;cursor:text;display:inline;white-space:nowrap;font-size:inherit}
.yt-series-label::selection{background:rgba(34,211,238,.4);color:#fff}
/* Now Playing エリア */
.yt-now-playing{width:100%;flex-basis:100%;margin-top:.35rem;padding-top:.45rem;border-top:1px solid rgba(148,163,184,.18);font-size:.72rem;line-height:1.55;display:flex;flex-direction:column;gap:.2rem}
.yt-now-label{font-weight:700;color:#94a3b8;letter-spacing:.06em;text-transform:uppercase;font-size:.62rem}
.yt-now-title{color:#f1f5f9;font-weight:600;user-select:text;-webkit-user-select:text;word-break:break-all;cursor:pointer;transition:color .15s}
.yt-now-title:hover{color:#22d3ee}
.yt-now-title::selection{background:rgba(34,211,238,.4);color:#fff}
.yt-now-url{color:#22d3ee;word-break:break-all;text-decoration:none;font-size:.68rem}
.yt-now-url:hover{text-decoration:underline}
@media(max-width:640px){
  .yt-now-title{display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;word-break:break-word}
  .yt-now-url{display:block}
}
/* 無料スマホ壁紙コーナー（Now Playing の下に表示） */
.yt-wp-corner{width:100%;flex-basis:100%;margin-top:.4rem;padding-top:.5rem;border-top:1px solid rgba(148,163,184,.18);display:flex;flex-direction:column;gap:.4rem}
.yt-wp-head{font-weight:800;color:#fbbf24;letter-spacing:.04em;font-size:.72rem;display:flex;align-items:center;gap:.3rem}
.yt-wp-hint{font-size:.58rem;color:#94a3b8;line-height:1.45}
.yt-wp-grid{display:flex;gap:.55rem;overflow-x:auto;padding-bottom:.35rem;-webkit-overflow-scrolling:touch;scrollbar-width:thin}
.yt-wp-grid::-webkit-scrollbar{height:6px}
.yt-wp-grid::-webkit-scrollbar-thumb{background:rgba(148,163,184,.4);border-radius:3px}
.yt-wp-item{flex:0 0 auto;width:80px;display:flex;flex-direction:column;gap:.22rem;text-align:center}
.yt-wp-thumb{display:block;width:80px;aspect-ratio:499/1080;object-fit:cover;border-radius:9px;border:1px solid rgba(148,163,184,.35);background:#0f172a;box-shadow:0 2px 10px rgba(0,0,0,.45);transition:border-color .15s,transform .15s}
.yt-wp-item:hover .yt-wp-thumb{border-color:#22d3ee;transform:translateY(-2px)}
.yt-wp-name{font-size:.54rem;color:#cbd5e1;line-height:1.28;word-break:break-word;min-height:2.1em}
.yt-wp-dl{font-size:.56rem;font-weight:800;color:#22d3ee;text-decoration:none;border:1px solid rgba(34,211,238,.5);border-radius:7px;padding:.15rem .2rem;display:block;white-space:nowrap}
.yt-wp-dl:hover{background:rgba(34,211,238,.16)}
.yt-bg-ctrl-sep{opacity:.4;color:#64748b;font-size:.7rem;user-select:none}
body.yt-only-mode>.site-nav-wrap,body.yt-only-mode>header,body.yt-only-mode>main,body.yt-only-mode>footer{display:none!important}
body.yt-only-mode .yt-bg-outer{z-index:100;pointer-events:auto}
body.yt-only-mode .yt-bg-vol-wrap{z-index:2147483647}
.yt-bg-ctx-menu{position:fixed;z-index:200;min-width:11rem;padding:.35rem 0;background:rgba(15,23,42,.96);border:1px solid rgba(34,211,238,.35);border-radius:10px;box-shadow:0 12px 40px rgba(0,0,0,.45);display:none;font-size:.78rem}
.yt-bg-ctx-menu button{display:block;width:100%;text-align:left;padding:.45rem .85rem;border:none;background:transparent;color:#e2e8f0;cursor:pointer;font:inherit}
.yt-bg-ctx-menu button:hover{background:rgba(34,211,238,.15);color:#fff}
.yt-bg-ctx-menu .yt-ctx-h{padding:.25rem .85rem .15rem;font-size:.62rem;letter-spacing:.06em;text-transform:uppercase;color:#64748b;font-weight:700}
/* stack page above background video */
body>:not(.yt-bg-outer):not(#ytBgVolumeWrap):not(#ytBgCtxMenu){position:relative;z-index:1}

#logoWrap{
 position:relative;
 width:100%;
 max-width:1200px;
 height:280px;
 margin:20px 0;
}
#logoGif{
 position:absolute;width:100%;height:100%;
 object-fit:contain;object-position:left center;opacity:.18;
}
#logoWrap canvas{
 position:absolute;width:100%;height:100%;
 top:0;left:0;
}
#logoModeBar{
 display:flex;justify-content:flex-start;gap:.5rem;margin:.4rem 0 .4rem;
 position:relative;z-index:10;flex-wrap:wrap;align-items:center;
}
.logo-mode-btn{
 font-size:.72rem;font-weight:700;padding:.38rem .85rem;border-radius:10px;
 border:1px solid rgba(34,211,238,.42);background:rgba(15,23,42,.65);
 color:#e0f2fe;cursor:pointer;transition:all .15s;
}
.logo-mode-btn:hover{border-color:rgba(34,211,238,.8);background:rgba(34,211,238,.18);color:#fff}
.logo-mode-btn.active{border-color:rgba(34,211,238,.9);background:rgba(34,211,238,.28);color:#fff;box-shadow:inset 0 0 0 1px rgba(255,255,255,.12)}

/* Dance Fixed のジャンル選択バー */
#danceFixedBar{
 display:flex;flex-wrap:wrap;gap:.3rem;margin:.2rem 0 1rem;
 padding:.4rem .55rem;border-radius:10px;
 background:rgba(15,23,42,.55);border:1px dashed rgba(34,211,238,.3);
 position:relative;z-index:10;
}
#danceFixedBar .df-label{
 font-size:.68rem;font-weight:700;color:#94a3b8;
 letter-spacing:.06em;margin-right:.35rem;align-self:center;
 white-space:nowrap;
}
.dance-fixed-btn{
 font-size:.66rem;font-weight:700;padding:.28rem .6rem;border-radius:8px;
 border:1px solid rgba(148,163,184,.4);background:rgba(15,23,42,.65);
 color:#cbd5e1;cursor:pointer;transition:all .15s;
}
.dance-fixed-btn:hover{border-color:rgba(34,211,238,.7);background:rgba(34,211,238,.14);color:#fff}
.dance-fixed-btn.active{border-color:#22d3ee;background:rgba(34,211,238,.3);color:#fff;box-shadow:inset 0 0 0 1px rgba(255,255,255,.15)}


/* =========================================================
   FULL TEXT MODE FOR LANGUAGE CARD & /top SUMMARY
   日本語・英語の長文を要約せず全文表示（横長・左右スクロール）
   注: 長い英語/日本語文章は .card-country (c.c / c.d) に入る
       .card-en は言語名（短い）なので対象外
========================================================= */

/* 長文(.card-country)は省略せず全文。縦の高さ制限は解除 */
.card-country,
.card .summary,
.card .excerpt{
  max-height:none !important;
  height:auto !important;
  -webkit-line-clamp:unset !important;
  text-overflow:unset !important;
}

/* スクロール制限解除（カード自体） */
.card--bio-scroll{
  overflow:visible !important;
}

/* 言語カードを横長に：グリッドを1カラムにして横幅いっぱいに */
.grid{
  grid-template-columns:1fr !important;
}

/* カード本体も横幅いっぱい */
.card{
  width:100% !important;
  max-width:100% !important;
}

/* bioScrollカードの長文（.card-country）のみ：横長・左右スクロール・左揃え */
.card--bio-scroll .card-country{
  display:block !important;
  width:100% !important;
  max-width:100% !important;
  box-sizing:border-box !important;
  font-size:1.0rem !important;
  line-height:1.95 !important;
  padding:1rem 1.6rem !important;
  text-align:left !important;
  background:rgba(0,0,0,0.22) !important;
  border-radius:14px !important;
  white-space:nowrap !important;
  overflow-x:auto !important;
  overflow-y:hidden !important;
  -webkit-overflow-scrolling:touch !important;
  overscroll-behavior-x:contain !important;
}

/* 横スクロールバーの見た目 */
.card-country::-webkit-scrollbar{height:9px}
.card-country::-webkit-scrollbar-thumb{background:rgba(34,211,238,.55);border-radius:5px}
.card-country::-webkit-scrollbar-thumb:hover{background:rgba(34,211,238,.85)}
.card-country::-webkit-scrollbar-track{background:rgba(255,255,255,.06);border-radius:5px}

/* 本文(.card-country: c.c / c.d)はリンクではないので、クリック/タップで
   画面遷移させず、マウス・指でテキスト選択＆コピーできるようにする */
.card-country{
  cursor:text !important;
  -webkit-user-select:text !important;
  -moz-user-select:text !important;
  -ms-user-select:text !important;
  user-select:text !important;
}

/* スマホ */
@media (max-width:768px){
  .card-country{
    font-size:1.0rem !important;
    line-height:1.9 !important;
    padding:.9rem 1rem !important;
  }
}



/* === 2026-06-08 YouTube操作パネル文字サイズ改善 === */
.yt-bg-vol-wrap,
.yt-bg-vol-wrap *{
    word-break: break-word !important;
    overflow-wrap: anywhere !important;
}

.yt-bg-vol-wrap label{font-size:1rem !important;}
.yt-bg-theme{font-size:1rem !important;}
.yt-bg-name-en{font-size:1rem !important;}
.yt-bg-search-row label{font-size:1rem !important;}
.yt-bg-search-row input[type=search]{font-size:1rem !important;}
.yt-bg-search-row .yt-bg-btn{font-size:1rem !important;}
.yt-bg-mini-btn{font-size:1rem !important;}

#ytNowPlaying,
.yt-now-playing,
.yt-title,
.yt-url,
.yt-desc,
.yt-description{
    font-size:1rem !important;
    line-height:1.5 !important;
    white-space:normal !important;
    word-break:break-word !important;
    overflow-wrap:anywhere !important;
}
/* === end === */

</style>

</head>
<body>
<div class="pixel-intro">
<div class="google-proposal" style="max-width:420px;margin:1rem auto .6rem;padding:.7rem 1rem;border:2px solid rgba(128,128,128,.6);border-radius:10px;text-align:left;line-height:1.6;">
<p style="margin:0 0 .1rem;"><strong>📣 Google様へのご提案！</strong></p>
<p style="margin:0 0 .5rem;">AppleのiPhoneのOS標準の「いつでも拡大縮小」機能を、Androidスマホとタブレットの全ての機種で、OS標準としてアップデートで対応してほしいです。</p>
<p lang="en" style="margin:0 0 .1rem;font-size:.9rem;opacity:.9;"><strong>📣 A proposal to Google!</strong></p>
<p lang="en" style="margin:0;font-size:.9rem;opacity:.9;">We would like the always-available zoom feature built into Apple's iPhone OS to be added as a standard OS feature, via an update, on all Android smartphones and tablets.</p>
</div>
<p style="text-align:center;margin:1rem auto .1rem;max-width:420px;font-size:.95rem;">💡 SMSのワンタイムパスワードが受け取れない場合に、設定から仮想メモリーを4GBから8GBに変更すると受け取れるようになる場合がございますので、お試しください。</p>
<p lang="en" style="text-align:center;margin:0 auto .6rem;max-width:420px;font-size:.88rem;opacity:.85;">💡 If you cannot receive SMS one-time passwords, changing the virtual memory from 4GB to 8GB in Settings may fix it. Please give it a try.</p>
<h2 style="font-size:1.3rem;margin:1rem 0 .2rem;text-align:center;">📱 2026年10月 スマホ紹介(楽天モバイル)<br><small lang="en" style="font-size:.8em;font-weight:600;">October 2026 Smartphone Picks (Rakuten Mobile)</small></h2>
<p style="text-align:center;margin:0 0 .1rem;font-size:.95rem;">8GBメモリの1円スマホはほとんど売り切れ。乗り換えならこの4台がおすすめです。</p>
<p lang="en" style="text-align:center;margin:0 0 .4rem;font-size:.88rem;opacity:.85;">Most 8GB-RAM 1-yen phones are sold out. If you are switching, we recommend these four.</p>
<p style="text-align:center;margin:0 0 .1rem;font-size:.95rem;">💡 スマホでLINEやカカオトークをご利用の方は、定期的にキャッシュをクリアされた方が処理が重くなりにくいのでお勧めです。</p>
<p lang="en" style="text-align:center;margin:0 0 .6rem;font-size:.88rem;opacity:.85;">💡 If you use LINE or KakaoTalk on your phone, clearing the cache regularly helps keep it from slowing down.</p>
<section class="arrows-we2-plus" style="max-width:420px;margin:1rem auto;padding:.9rem 1rem;border:1px solid rgba(128,128,128,.5);border-radius:10px;text-align:left;line-height:1.6;">
<h3 style="font-size:1.1rem;margin:0 0 .4rem;text-align:center;">① 富士通 arrows We2 Plus(未使用品)</h3>
<p style="text-align:center;margin:0 0 .5rem;"><img src="data:image/webp;base64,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" alt="arrows We2 Plus 本体(正面・背面) / front and back" width="200" height="200" style="max-width:100%;height:auto;"></p>
<p style="margin:.8rem 0 .2rem;font-size:1.05rem;text-align:center;"><strong>🛒 Amazonの整備済み品(docomo版 F-51E)</strong><br><small lang="en" style="font-size:.8em;opacity:.85;">Refurbished units on Amazon (docomo version F-51E)</small></p>
<div style="text-align:center;margin:.6rem 0;"><img src="data:image/webp;base64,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" alt="arrows We2 Plus スレートグレイ(正面・背面) / Slate Gray, front and back" width="200" style="max-width:100%;height:auto;"><br><strong>スレートグレイ / Slate Gray</strong><br><small>整備済み品・Android 14・6.6インチ・ROM 256GB / RAM 8GB・バッテリー5000mAh</small><br><small lang="en" style="opacity:.85;">Refurbished, Android 14, 6.6-inch, 256GB ROM / 8GB RAM, 5000mAh battery</small><br><a href="https://www.amazon.co.jp/dp/B0FXFVQYZX" target="_blank" rel="noopener noreferrer">🛒 Amazonで見る / View on Amazon</a></div>
<div style="text-align:center;margin:.6rem 0;"><img src="data:image/webp;base64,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" alt="arrows We2 Plus シャンパンシルバー(正面・背面) / Champagne Silver, front and back" width="200" style="max-width:100%;height:auto;"><br><strong>シャンパンシルバー / Champagne Silver</strong><br><small>整備済み品・Android 14・6.6インチ・ROM 256GB / RAM 8GB・バッテリー5000mAh</small><br><small lang="en" style="opacity:.85;">Refurbished, Android 14, 6.6-inch, 256GB ROM / 8GB RAM, 5000mAh battery</small><br><a href="https://www.amazon.co.jp/dp/B0FXFT2J8D" target="_blank" rel="noopener noreferrer">🛒 Amazonで見る / View on Amazon</a></div>
<p style="margin:.3rem 0 0;"><strong>メモリ8GB版</strong>と<strong>12GB版</strong>があります(ストレージはどちらも256GB)。国産ブランドで、未使用品を探してみるのもおすすめです。</p>
<p lang="en" style="font-size:.88rem;opacity:.85;margin:.1rem 0 .5rem;">Available in <strong>8GB</strong> and <strong>12GB</strong> RAM versions (256GB storage for both). A Japanese-brand phone; looking for an unused (new, unopened) unit is also worth a try.</p>
<ul style="margin:.4rem 0 .1rem;padding-left:1.3rem;">
<li>メモリ8GB版(ドコモ・楽天モバイル版) / <strong>12GB版(SIMフリー版 M06)</strong></li>
<li>ストレージ256GB(microSDで最大1TBまで拡張可)</li>
<li>約6.6インチ 有機EL(フルHD+ 2,400×1,080)</li>
<li>カメラ：約5,010万画素広角(F1.8・光学手ブレ補正) + 約800万画素超広角 / 前面約1,610万画素</li>
<li>バッテリー5,000mAh / Snapdragon 7s Gen 2</li>
<li>防水(IPX5/IPX8)・防塵(IP6X)、MIL-STD-810H準拠の試験を実施</li>
<li>おサイフケータイ対応 / 指紋認証・顔認証</li>
<li>脈波センサーで自律神経の活性度を測定(We2 Plusのみの機能)</li>
<li>約182g、約162×75×8.5mm</li>
</ul>
<ul lang="en" style="margin:0 0 .6rem;padding-left:1.3rem;font-size:.88rem;opacity:.85;">
<li>8GB RAM (Docomo / Rakuten Mobile versions) / <strong>12GB RAM (SIM-free version M06)</strong></li>
<li>256GB storage (expandable up to 1TB with microSD)</li>
<li>About 6.6-inch OLED (Full HD+, 2,400x1,080)</li>
<li>Camera: 50.1MP wide (F1.8, optical image stabilization) + 8MP ultra-wide / 16.1MP front</li>
<li>5,000mAh battery / Snapdragon 7s Gen 2</li>
<li>Water resistance (IPX5/IPX8) and dust resistance (IP6X); tested to MIL-STD-810H items</li>
<li>Osaifu-Keitai (mobile wallet) supported / fingerprint and face authentication</li>
<li>Pulse-wave sensor measures autonomic nervous system activity (We2 Plus only)</li>
<li>About 182g, about 162 x 75 x 8.5mm</li>
</ul>
<p style="margin:.6rem 0 .2rem;padding:.5rem .7rem;border-left:3px solid rgba(128,128,128,.6);">💬 オンラインは売り切れですが、店頭のRakutenモバイルショップに在庫があり、1円で購入できればお買い得だと思います。</p>
<p lang="en" style="font-size:.88rem;opacity:.85;margin:.1rem 0 .6rem;padding-left:.7rem;">💬 It is sold out online, but if a Rakuten Mobile shop has it in stock in store and you can buy it for 1 yen, I think it is a great deal.</p>
<p style="margin:.3rem 0 0;"><small>未使用品の価格・在庫は販売店ごとに異なります。最新の情報はご自身でご確認ください。</small></p>
<p lang="en" style="font-size:.88rem;opacity:.85;margin:.1rem 0 .5rem;">Prices and stock of unused units vary by seller. Please check the latest information yourself.</p>
<p style="margin:.5rem 0 0;text-align:center;"><a href="https://www.google.com/search?q=%E5%AF%8C%E5%A3%AB%E9%80%9A+arrows+we2+plus+%E6%9C%AA%E4%BD%BF%E7%94%A8" target="_blank" rel="noopener noreferrer">🔎 「富士通 arrows we2 plus 未使用」を検索 / Search</a><br><a href="https://network.mobile.rakuten.co.jp/product/smartphone/arrows-we2-plus/" target="_blank" rel="noopener noreferrer">▶️ 楽天モバイル arrows We2 Plus(仕様) / Specs</a></p>
</section>
<section class="pixel-11" style="max-width:420px;margin:1rem auto;padding:.9rem 1rem;border:1px solid rgba(128,128,128,.5);border-radius:10px;text-align:left;line-height:1.6;border-width:2px;">
<h3 style="font-size:1.2rem;margin:0 0 .4rem;text-align:center;">② Google Pixel 11</h3>
<p style="text-align:center;margin:0 0 .5rem;"><img src="data:image/webp;base64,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" alt="Google Pixel 11 本体(正面・背面) / front and back" width="240" height="240" style="max-width:100%;height:auto;"></p>
<p style="text-align:center;margin:.3rem 0 0;font-size:1.6rem;font-weight:800;line-height:1.3;">システムメモリ12GB<br><span lang="en" style="font-size:.8em;">12GB System Memory (RAM)</span></p>
<p style="text-align:center;margin:.2rem 0 0;font-size:.95rem;">8GB機より4GB多く、アプリの切り替えやAI(Gemini)も余裕で動きます</p>
<p lang="en" style="text-align:center;margin:0 0 .6rem;font-size:.88rem;opacity:.85;">4GB more than 8GB models: smoother app switching and AI (Gemini).</p>
<p style="margin:.3rem 0 .2rem;font-size:1.1rem;"><strong>💴 本体48回払い(楽天カード払いのみ)</strong></p>
<ul style="margin:0 0 .1rem;padding-left:1.3rem;">
<li><strong>256GB</strong>：1〜24回目 <strong>月1,990円</strong> / 25〜47回目 月3,839円 / 48回目 3,843円(一括払い139,900円)</li>
<li><strong>512GB(おすすめ)</strong>：1〜24回目 <strong>月2,990円</strong> / 25〜47回目 月3,881円 / 48回目 3,887円(一括払い164,910円)</li>
</ul>
<p style="margin:0 0 .4rem;"><small>25カ月目以降に条件を満たして返却すれば、残りの支払いは不要です。</small></p>
<p lang="en" style="font-size:.88rem;opacity:.85;margin:.1rem 0 .1rem;"><strong>💴 48-installment plan (Rakuten Card only)</strong></p>
<ul lang="en" style="margin:0 0 .1rem;padding-left:1.3rem;font-size:.88rem;opacity:.85;">
<li><strong>256GB</strong>: payments 1-24 <strong>1,990 yen/month</strong> / 25-47 3,839 yen/month / 48th 3,843 yen (lump sum 139,900 yen)</li>
<li><strong>512GB (recommended)</strong>: payments 1-24 <strong>2,990 yen/month</strong> / 25-47 3,881 yen/month / 48th 3,887 yen (lump sum 164,910 yen)</li>
</ul>
<p lang="en" style="font-size:.88rem;opacity:.85;margin:0 0 .6rem;">If you return the device under the conditions from month 25, the remaining payments are not required.</p>
<ul style="margin:.4rem 0 .1rem;padding-left:1.3rem;">
<li><strong>メモリ12GB</strong> / ストレージ256GB または <strong>512GB(おすすめ)</strong></li>
<li>ハイレゾオーディオ対応</li>
<li>約6.3インチ OLEDディスプレイ</li>
<li>カメラ：48MP広角 + 13MP超広角 + 10.8MP望遠</li>
<li>バッテリー4,985mAh / Gemini Intelligenceに最適化</li>
</ul>
<ul lang="en" style="margin:0 0 .6rem;padding-left:1.3rem;font-size:.88rem;opacity:.85;">
<li><strong>12GB RAM</strong> / 256GB or <strong>512GB (recommended)</strong> storage</li>
<li>Hi-res audio supported</li>
<li>About 6.3-inch OLED display</li>
<li>Camera: 48MP wide + 13MP ultra-wide + 10.8MP telephoto</li>
<li>4,985mAh battery / optimized for Gemini Intelligence</li>
</ul>
<p style="margin:.3rem 0 0;">他社から初めて乗り換えると最大16,000ポイント還元(事前エントリー必要)。</p>
<p lang="en" style="font-size:.88rem;opacity:.85;margin:.1rem 0 .5rem;">Up to 16,000 points back when switching from another carrier for the first time (pre-entry required).</p>
<p style="margin:.5rem 0 0;text-align:center;"><a href="https://network.mobile.rakuten.co.jp/product/smartphone/google-pixel-11/" target="_blank" rel="noopener noreferrer">▶️ 楽天モバイル Google Pixel 11 / Rakuten Mobile</a></p>
</section>
<section class="pixel-10a" style="max-width:420px;margin:1rem auto;padding:.9rem 1rem;border:1px solid rgba(128,128,128,.5);border-radius:10px;text-align:left;line-height:1.6;">
<h3 style="font-size:1.1rem;margin:0 0 .4rem;text-align:center;">③ Google Pixel 10a</h3>
<p style="text-align:center;margin:0 0 .5rem;"><img src="data:image/webp;base64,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" alt="Google Pixel 10a 本体(正面・背面) / front and back" width="200" height="200" style="max-width:100%;height:auto;"></p>
<p style="margin:.3rem 0 0;">メモリ8GBでハイレゾオーディオ対応。もっと安く乗り換えたい人向けです。</p>
<p lang="en" style="font-size:.88rem;opacity:.85;margin:.1rem 0 .5rem;">8GB RAM with hi-res audio. For those who want to switch more cheaply.</p>
<p style="margin:.3rem 0 0;"><strong>💴 本体48回払い：1〜24回目は月990円</strong><br><small>(25回目以降は月2,750円、楽天カード払いのみ)。一括払いは89,760円〜。</small></p>
<p lang="en" style="font-size:.88rem;opacity:.85;margin:.1rem 0 .6rem;"><strong>💴 48-installment plan: 990 yen/month for payments 1-24</strong> (2,750 yen/month from the 25th; Rakuten Card only). Lump sum from 89,760 yen.</p>
<ul style="margin:.4rem 0 .1rem;padding-left:1.3rem;">
<li>メモリ8GB / ストレージ128GB・256GB</li>
<li>ハイレゾオーディオ対応</li>
<li>約6.3インチ OLEDディスプレイ</li>
<li>カメラ：48MP広角 + 13MP超広角</li>
<li>バッテリー5,100mAh / Gemini対応</li>
</ul>
<ul lang="en" style="margin:0 0 .6rem;padding-left:1.3rem;font-size:.88rem;opacity:.85;">
<li>8GB RAM / 128GB or 256GB storage</li>
<li>Hi-res audio supported</li>
<li>About 6.3-inch OLED display</li>
<li>Camera: 48MP wide + 13MP ultra-wide</li>
<li>5,100mAh battery / Gemini</li>
</ul>
<p style="margin:.3rem 0 0;">他社から初めて乗り換えると最大16,000ポイント還元(事前エントリー必要)。</p>
<p lang="en" style="font-size:.88rem;opacity:.85;margin:.1rem 0 .5rem;">Up to 16,000 points back when switching from another carrier for the first time (pre-entry required).</p>
<p style="margin:.5rem 0 0;text-align:center;"><a href="https://network.mobile.rakuten.co.jp/product/smartphone/google-pixel-10a/" target="_blank" rel="noopener noreferrer">▶️ 楽天モバイル Google Pixel 10a / Rakuten Mobile</a></p>
</section>
<section class="oppo-reno11-a" style="max-width:420px;margin:1rem auto;padding:.9rem 1rem;border:1px solid rgba(128,128,128,.5);border-radius:10px;text-align:left;line-height:1.6;">
<h3 style="font-size:1.1rem;margin:0 0 .4rem;text-align:center;">④ OPPO Reno11 A(未使用品)</h3>
<p style="text-align:center;margin:0 0 .5rem;"><img src="data:image/webp;base64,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" alt="OPPO Reno11 A 本体(コーラルパープル・ダークグリーン) / Coral Purple and Dark Green" width="280" style="max-width:100%;height:auto;"></p>
<p style="margin:.3rem 0 0;"><strong>メモリ8GB</strong>と、<strong>アウトカメラの解像度が高い(約6,400万画素)</strong>のが特徴です。</p>
<p lang="en" style="font-size:.88rem;opacity:.85;margin:.1rem 0 .5rem;"><strong>8GB RAM</strong> and a <strong>high-resolution rear camera (about 64MP)</strong> are the key features.</p>
<ul style="margin:.4rem 0 .1rem;padding-left:1.3rem;">
<li>メモリ8GB / ストレージ128GB(microSDで最大2TBまで対応)</li>
<li>アウトカメラ：約6,400万画素メイン + 約800万画素超広角(112°) + 約200万画素マクロ / インカメラ約3,200万画素</li>
<li>約6.7インチ 有機EL、120Hz</li>
<li>バッテリー5,000mAh、67W SUPERVOOC急速充電(約48分で100%)</li>
<li>防水・防塵 IP65 / おサイフケータイ(FeliCa)対応</li>
<li>MediaTek Dimensity 7050 / 約177g、厚さ約7.6mm</li>
<li>カラー：ダークグリーン、コーラルパープル</li>
</ul>
<ul lang="en" style="margin:0 0 .6rem;padding-left:1.3rem;font-size:.88rem;opacity:.85;">
<li>8GB RAM / 128GB storage (microSD up to 2TB)</li>
<li>Rear camera: about 64MP main + about 8MP ultra-wide (112 degrees) + about 2MP macro / 32MP front camera</li>
<li>About 6.7-inch OLED, 120Hz</li>
<li>5,000mAh battery, 67W SUPERVOOC fast charging (100% in about 48 minutes)</li>
<li>IP65 water and dust resistance / Osaifu-Keitai (FeliCa) supported</li>
<li>MediaTek Dimensity 7050 / about 177g, about 7.6mm thick</li>
<li>Colors: Dark Green, Coral Purple</li>
</ul>
<p style="margin:.3rem 0 0;"><small>未使用品の価格・在庫は販売店ごとに異なります。最新の情報はご自身でご確認ください。</small></p>
<p lang="en" style="font-size:.88rem;opacity:.85;margin:.1rem 0 .5rem;">Prices and stock of unused units vary by seller. Please check the latest information yourself.</p>
<p style="margin:.5rem 0 0;text-align:center;"><a href="https://www.google.com/search?q=OPPO+RENO11A+%E6%9C%AA%E4%BD%BF%E7%94%A8" target="_blank" rel="noopener noreferrer">🔎 「OPPO RENO11A 未使用」を検索 / Search</a><br><a href="https://www.oppo.com/jp/smartphones/series-reno/reno11-a/specs/" target="_blank" rel="noopener noreferrer">▶️ OPPO Reno11 A(仕様) / Specs</a></p>
</section>
<p style="text-align:center;margin:0 0 1rem;"><small>(価格・条件は2026-10-26時点の楽天モバイル公式ページ記載。最新は公式で確認。Pixel 11・10aの分)<br><span lang="en">Prices and terms as listed on the Rakuten Mobile official pages on 2026-10-26 (Pixel 11 and 10a). Please check the official pages for the latest.</span></small></p>
</div>
<p style="text-align:center;font-size:1.2rem;font-weight:700;margin:0.8rem 0;"><a href="https://ameblo.jp/www-aon/entry-12981724246.html" target="_blank" rel="noopener noreferrer">今の上海は経済崩壊でシャッター街なの？</a></p>
<p style="text-align:center;font-size:1.2rem;margin:1rem 0;">民間ガン治療法<br><br>ボランティア情報<br><br><a href="https://ameblo.jp/www-aon/entry-12981774738.html" target="_blank" rel="noopener noreferrer">https://ameblo.jp/www-aon/entry-12981774738.html</a></p>
<div class="top-intro" style="margin:1rem auto;padding:.8rem 1rem;max-width:42rem;text-align:left;line-height:1.8;font-size:1.1rem;">
    <p style="margin:0 0 .8rem;">CLAUDEと言うAIをマスターして使いこなしておりますので、<br>様々なプログラム言語とフレームワーク対応可能で、<br>様々なWEBサイトやスマホアプリ開発が可能で御座います。</p>
    <p style="margin:0;"><a href="mailto:norukia.jp@gmail.com">norukia.jp@gmail.com</a><br>
    MASAHIRO ISHIZUKA<br>
    郵便番号　197-0828<br>
    AKIRUNO-CITY<br>
    <a href="tel:09075555011">090-7555-5011</a></p>
  </div>

<p style="text-align:center;font-size:.85rem;margin:0.5rem 0;"><a href="https://ameblo.jp/www-aon/entry-12974607800.html" target="_blank" rel="noopener">📝 上下水道配管や屋根瓦などのハイテク新素材。パナホームとヤマダホームのコーキングレス外壁</a></p>

<?php
$mlja = ($lang === 'ja');
$return_label = '🌐 Back to Language Cards';

if ($lang === 'ja') {
  $return_label = '🌐 言語カード選択に戻る';
} elseif ($lang === 'en') {
  $return_label = '🌐 Back to Language Cards';
} elseif ($lang === 'ru') {
  $return_label = '🌐 Вернуться к выбору языка';
} elseif ($lang === 'zh-CN' || $lang === 'cn') {
  $return_label = '🌐 返回语言卡选择';
} elseif ($lang === 'ko') {
  $return_label = '🌐 언어 카드 선택으로 돌아가기';
} elseif ($lang === 'fa') {
  $return_label = '🌐 بازگشت به انتخاب زبان';
} elseif ($lang === 'ar') {
  $return_label = '🌐 العودة إلى اختيار اللغة';
}
?>


<?php if ($is_mixlist): ?>
<div id="root-back-link-wrap"
     style="
      position:relative;
      z-index:99999;
      padding-top:120px;
      padding-left:18px;
      margin-bottom:18px;
     ">

  <a href="https://audiocafe.tokyo/?google_translate=0"
     id="root-back-link"
     target="_top"
     rel="noopener"
     onclick="return forceRootHome(event);"
     style="
      display:inline-block;
      font-size:2.4em;
      font-weight:bold;
      line-height:1.6;
      text-decoration:none;
      color:#00ccff;
      background:rgba(0,0,0,0.78);
      padding:16px 24px;
      border-radius:18px;
      box-shadow:0 4px 18px rgba(0,0,0,0.35);
      position:relative;
      z-index:99999;
      <?= ($lang !== 'ja') ? 'margin-top:120px;' : 'margin-top:90px;' ?>
     ">

     ⬅ 言語選択前の https://audiocafe.tokyo ルートに戻る

  </a>

</div>

<script>
/* [v23] PHP file_exists() による同ドメイン配下パス存在チェック結果 */
var __AC_NAV_LOCAL = <?= json_encode($_ac_nav_local, JSON_THROW_ON_ERROR) ?>;
</script>
<script>
console.log('%c[YT-BG v15] Play in Background チェックボックス追加・非背景モード外部遷移ループ実装', 'background:#0f172a;color:#22d3ee;padding:4px 8px;border-radius:4px;font-weight:700');
function forceRootHome(e){

  e.preventDefault();

  // Google Translate iframe対策
  try{
    if(window.location.hostname.indexOf('translate.goog') !== -1){
      window.top.location.href = 'https://audiocafe.tokyo/';
      return false;
    }
  }catch(err){}

  // 翻訳Cookie削除
  document.cookie = 'googtrans=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;';
  document.cookie = 'googtrans=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/; domain=.audiocafe.tokyo;';

  // 強制的に翻訳無しルートへ
  window.top.location.replace('https://audiocafe.tokyo/');

  return false;
}
</script>

<style>
@media (max-width:768px){

  #root-back-link-wrap{
    padding-top:140px !important;
    padding-left:12px !important;
  }

  #root-back-link{
    font-size:1.65em !important;
    line-height:1.7 !important;
  }

}
</style>
<?php endif; ?>



<script>
/* 日本語カード選択でこのページに来た場合: URLの ?lang=ja と _ac_nav を消してクリーンに保つ
   （言語カードページ自体は翻訳しないため、パラメータは表示専用で不要） */
(function(){
  try{
    var u = new URL(location.href);
    var changed = false;
    if(u.searchParams.get('lang') === 'ja'){ u.searchParams.delete('lang'); changed = true; }
    if(u.searchParams.has('_ac_nav')){ u.searchParams.delete('_ac_nav'); changed = true; }
    if(u.searchParams.has('_ac_fixtop')){ u.searchParams.delete('_ac_fixtop'); changed = true; }
    if(changed){
      history.replaceState(null, '', u.pathname + (u.search ? u.search : '') + u.hash);
    }
  }catch(e){}
})();
</script>

<div class="yt-bg-outer" aria-hidden="true"><div id="yt-bg-player-host"></div>
  <div id="introTimerBox" style="position:absolute;top:10px;right:10px;background:rgba(0,0,0,.75);color:#fff;padding:6px 12px;border-radius:10px;font-weight:700;font-size:.85rem;z-index:50;display:none;backdrop-filter:blur(6px);border:1px solid rgba(255,255,255,.25);font-variant-numeric:tabular-nums;letter-spacing:.04em">
    次の動画まで <span id="introTimerValue">60</span>秒
  </div>
  <div id="introTimerBar" style="position:absolute;left:0;bottom:0;height:3px;width:100%;background:linear-gradient(90deg,#22d3ee,#4ade80);transform-origin:left;z-index:50;display:none"></div>
</div>
<div class="yt-bg-vol-wrap" id="ytBgVolumeWrap" role="group" aria-label="Background YouTube volume">
  <span id="ytSeriesLabel" style="display:none"></span>
  <div class="yt-close-row" style="margin-bottom:.4rem">
    <button type="button" id="ytPanelClose" style="font-size:clamp(0.7rem, 2.2vw, 0.95rem);font-weight:800;padding:clamp(0.4rem, 1.5vw, 0.7rem) clamp(0.8rem, 3vw, 1.4rem);border-radius:14px;border:2px solid rgba(34,211,238,.8);background:rgba(15,23,42,.95);color:#22d3ee;cursor:pointer;white-space:nowrap;backdrop-filter:blur(12px);box-shadow:0 4px 24px rgba(34,211,238,.3),0 8px 32px rgba(0,0,0,.5);letter-spacing:.06em">✕ CLOSE</button>
  </div>
  <div class="yt-now-playing" id="ytNowPlaying">
    <span class="yt-now-label">▶ Now Playing</span>
    <span class="yt-now-title" id="ytNowTitle" title="タップ → 動画/ページを開く">— Title Unknown —</span>
    <a class="yt-now-url" id="ytNowUrl" href="#" data-no-translate="1" target="_blank" rel="noopener noreferrer"></a>
  </div>
  <div style="display:flex;align-items:center;gap:.6rem;width:100%">
    <label for="ytBgVolume" style="white-space:nowrap;flex-shrink:0;font-size:.8rem;font-weight:700;color:#e2e8f0;letter-spacing:.06em">VOLUME</label>
    <input type="range" id="ytBgVolume" min="0" max="100" value="0" step="1" style="flex:1;min-width:0" />
  </div>
  <div class="yt-bg-ctrl-row">
    <button type="button" class="yt-bg-mini-btn" id="ytBgPrev">◀ BACK</button>
    <button type="button" class="yt-bg-mini-btn" id="ytBgRew">REW</button>
    <span class="yt-bg-ctrl-sep" aria-hidden="true">|</span>
    <button type="button" class="yt-bg-mini-btn" id="ytBgPlayBtn">Play</button>
    <button type="button" class="yt-bg-mini-btn" id="ytBgStopBtn">Stop</button>
    <span class="yt-bg-ctrl-sep" aria-hidden="true">|</span>
    <button type="button" class="yt-bg-mini-btn" id="ytBgFf">FF</button>
    <button type="button" class="yt-bg-mini-btn" id="ytBgNext">NEXT ▶</button>
  </div>
  <div class="yt-bg-ctrl-row" style="margin-top:.3rem">
    <button type="button" class="yt-bg-mini-btn" id="ytBgLoopToggle" aria-pressed="false">Loop OFF</button>
    <span class="yt-bg-ctrl-sep" aria-hidden="true">|</span>
    <span id="ytBgStatusLabel" style="font-size:.72rem;font-weight:700;color:#67e8f9;letter-spacing:.04em">Stop Now</span>
  </div>
  <div class="yt-bg-search-row">
    <input type="text" id="ytBgSearch" value="" placeholder="URL または 検索ワード" autocomplete="off" enterkeyhint="go" />
    <button type="button" class="yt-bg-mini-btn" id="ytBgSearchApply">SEARCH</button>
    <button type="button" class="yt-bg-mini-btn" id="ytBgOnlyToggle" aria-pressed="false">YouTube</button>
  </div>
  <div class="yt-bg-search-row" style="border-top:1px solid rgba(148,163,184,.18);margin-top:.3rem;padding-top:.45rem;gap:.35rem .45rem">
    <span style="font-size:.72rem;font-weight:700;color:#cbd5e1;white-space:nowrap">シリーズ</span>
    <span id="ytSeriesBtns"></span>
  </div>
  <div class="yt-wp-corner" id="ytWallpaperCorner">
    <span class="yt-wp-head">🎁 無料 スマホ壁紙コーナー</span>
    <span class="yt-wp-hint">画像をタップで原寸表示 →「⬇ 保存」または画像長押しで端末に保存できます。</span>
    <div class="yt-wp-grid">
      <div class="yt-wp-item">
        <a href="https://stat.ameba.jp/user_images/20260505/16/www-aon/87/8b/p/o0499108015778827097.png" target="_blank" rel="noopener noreferrer">
          <img class="yt-wp-thumb" loading="lazy" src="https://stat.ameba.jp/user_images/20260505/16/www-aon/87/8b/p/o0499108015778827097.png?caw=200" alt="NTT IOWN 井上飛鳥さん 黒服 スマホ壁紙">
        </a>
        <span class="yt-wp-name">NTT IOWN 井上飛鳥さん 黒服</span>
        <a class="yt-wp-dl" href="https://stat.ameba.jp/user_images/20260505/16/www-aon/87/8b/p/o0499108015778827097.png" download="ino-asuka-black.png" target="_blank" rel="noopener noreferrer">⬇ 保存</a>
      </div>
      <div class="yt-wp-item">
        <a href="https://stat.ameba.jp/user_images/20260505/16/www-aon/1e/87/j/o0499108015778824305.jpg" target="_blank" rel="noopener noreferrer">
          <img class="yt-wp-thumb" loading="lazy" src="https://stat.ameba.jp/user_images/20260505/16/www-aon/1e/87/j/o0499108015778824305.jpg?caw=200" alt="NTT IOWN 井上飛鳥さん 白服 スマホ壁紙">
        </a>
        <span class="yt-wp-name">NTT IOWN 井上飛鳥さん 白服</span>
        <a class="yt-wp-dl" href="https://stat.ameba.jp/user_images/20260505/16/www-aon/1e/87/j/o0499108015778824305.jpg" download="ino-asuka-white.jpg" target="_blank" rel="noopener noreferrer">⬇ 保存</a>
      </div>
      <div class="yt-wp-item">
        <a href="https://stat.ameba.jp/user_images/20260505/16/www-aon/c2/90/p/o0499108015778820256.png" target="_blank" rel="noopener noreferrer">
          <img class="yt-wp-thumb" loading="lazy" src="https://stat.ameba.jp/user_images/20260505/16/www-aon/c2/90/p/o0499108015778820256.png?caw=200" alt="大阪の神様ビリケン スマホ壁紙">
        </a>
        <span class="yt-wp-name">大阪の神様ビリケン</span>
        <a class="yt-wp-dl" href="https://stat.ameba.jp/user_images/20260505/16/www-aon/c2/90/p/o0499108015778820256.png" download="osaka-billiken.png" target="_blank" rel="noopener noreferrer">⬇ 保存</a>
      </div>
      <div class="yt-wp-item">
        <a href="https://stat.ameba.jp/user_images/20260505/18/www-aon/16/38/p/o0498108015778869116.png" target="_blank" rel="noopener noreferrer">
          <img class="yt-wp-thumb" loading="lazy" src="https://stat.ameba.jp/user_images/20260505/18/www-aon/16/38/p/o0498108015778869116.png?caw=200" alt="大型スピーカー紹介のTONOさん スマホ壁紙">
        </a>
        <span class="yt-wp-name">大型スピーカー紹介のTONOさん</span>
        <a class="yt-wp-dl" href="https://stat.ameba.jp/user_images/20260505/18/www-aon/16/38/p/o0498108015778869116.png" download="tono-speaker.png" target="_blank" rel="noopener noreferrer">⬇ 保存</a>
      </div>
    </div>
  </div>
</div>
<!-- パネルが閉じている時に表示するOPENボタン -->
<button type="button" id="ytPanelOpen" style="display:none;position:fixed;top:1rem;right:1rem;z-index:2147483647;font-size:clamp(0.7rem, 2.2vw, 0.95rem);font-weight:800;padding:clamp(0.4rem, 1.5vw, 0.7rem) clamp(0.8rem, 3vw, 1.4rem);border-radius:14px;border:2px solid rgba(34,211,238,.8);background:rgba(15,23,42,.95);color:#22d3ee;cursor:pointer;backdrop-filter:blur(12px);box-shadow:0 4px 24px rgba(34,211,238,.3),0 8px 32px rgba(0,0,0,.5);letter-spacing:.06em">▶ OPEN</button>

<nav class="site-nav-wrap" aria-label="All domains"><span class="sn-title">Domains — home / top</span><p class="sn-gh" style="margin:.35rem 0 0;font-size:.62rem;text-align:center"><a href="https://github.com/aon-tokyo/aon/blob/cursor/audiocafe-vite-static-4d1a/aon.co.jp/index.html" style="color:var(--cyan)" >GitHub でこのページのソースを表示</a></p><div class="site-nav-rows"><div class="site-nav-row"><span class="sn-d">audiocafe.tokyo</span><span class="sn-sep">·</span><a href="https://audiocafe.tokyo/">/</a><span class="sn-sep">·</span><a href="https://audiocafe.tokyo/top/">/top</a></div></div><div style="width:100%;max-width:52rem;margin:.55rem auto 0;padding:.55rem .75rem .45rem;border-top:1px solid rgba(255,255,255,.08);text-align:left"><div style="font-weight:700;font-size:.58rem;letter-spacing:.08em;text-transform:uppercase;color:#64748b;margin-bottom:.35rem">GitHub — <code style="font-size:.62rem;background:rgba(255,255,255,.08);padding:.1rem .25rem;border-radius:3px">index.html</code> <span style="font-weight:500;text-transform:none;color:#64748b">(root · branch <code style="font-size:.62rem">cursor/audiocafe-vite-static-4d1a</code>)</span></div><table style="width:100%;border-collapse:collapse;font-size:.62rem;line-height:1.45"><thead><tr style="border-bottom:1px solid rgba(255,255,255,.12)"><th style="text-align:left;padding:.2rem .35rem .35rem 0;color:#cbd5e1;font-weight:600;width:7.5rem">ドメイン</th><th style="text-align:left;padding:.2rem 0 .35rem;color:#cbd5e1;font-weight:600">リンク</th></tr></thead><tbody></tbody></table></div></nav>


<header class="header">
  <div id="logoWrap">
    <img id="logoGif" alt="AUDIOCAFE logo">
    <canvas id="logoCanvas"></canvas>
  </div>
  <div id="logoModeBar">
    <button class="logo-mode-btn active" data-mode="scroll">🌈 スクロール</button>
    <button class="logo-mode-btn" data-mode="dance">💃 Dance</button>
    <button class="logo-mode-btn" data-mode="danceFixed">🎯 Dance Fixed</button>
    <button class="logo-mode-btn" data-mode="danceAI">🤖 Dance AI</button>
    <button class="logo-mode-btn" data-mode="wave">🌊 波</button>
    <button class="logo-mode-btn" data-mode="explode">💥 爆発</button>
    <button class="logo-mode-btn" data-mode="orbit">🌀 オービット</button>
  </div>
  <div id="danceFixedBar">
    <span class="df-label">Genre →</span>
    <button class="dance-fixed-btn active" data-genre="kabuki">🎭 歌舞伎</button>
    <button class="dance-fixed-btn" data-genre="egypt">🏛 エジプト</button>
    <button class="dance-fixed-btn" data-genre="india">🕉 インド</button>
    <button class="dance-fixed-btn" data-genre="hiphop">🎤 HIPHOP</button>
    <button class="dance-fixed-btn" data-genre="kpop">💖 K-POP</button>
    <button class="dance-fixed-btn" data-genre="latin">💃 ラテン</button>
    <button class="dance-fixed-btn" data-genre="orchestra">🎻 オーケストラ</button>
    <button class="dance-fixed-btn" data-genre="jazz">🎷 JAZZ</button>
    <button class="dance-fixed-btn" data-genre="ethnic">🪘 民族</button>
    <button class="dance-fixed-btn" data-genre="freestyle">✨ フリースタイル</button>
  </div>
  <audio id="audio" src="/audio/bg.wav" loop preload="none"></audio>
  <a href="https://audiocafe.tokyo/" class="logo" style="display:none">audiocafe.tokyo</a>
  <p class="subtitle">Please select your native language.</p>
  <p class="note">あなたの母国語を選択してください。2回目の選択時はブラウザを閉じて再度開いてください。<br>動画を視聴するには日本語を選択してください。</p>
  <br>
  <br>
  <li><a href="https://aon.tokyo/cancer" target="_blank" rel="noopener noreferrer">Cancer Therapy. ガン治療法はこちら。</a></li>
  <li><a href="/mono-sub-out/mono-sub-out-fully-balanced.pdf" target="_blank" rel="noopener noreferrer">Subwoofer output circuit (PDF, balanced &amp; unbalanced). サブウーファー出力 回路図(PDF・完全バランス用/アンバランス用)はこちら。</a> <small>[<a href="/mono-sub-out/mono_sub_out_schematic.jpg" target="_blank" rel="noopener noreferrer">JPG 完全バランス用</a> / <a href="/mono-sub-out/mono_sub_out_unbalanced.jpg" target="_blank" rel="noopener noreferrer">JPG アンバランス用</a>]</small></li>
  <br>
  <br>

  <div class="search-wrap">
    <svg class="search-icon" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
    <input type="text" class="search" id="search" placeholder="Search languages..." autocomplete="off">
  </div>
  <div class="pills" id="pills"></div>
</header>

<main class="main" id="main"></main>
<div id="acNavChoiceModal" class="ac-nav-modal" hidden aria-modal="true" role="dialog" aria-labelledby="acNavChoiceTitle">
  <div class="ac-nav-modal__backdrop" data-ac-nav-dismiss="1"></div>
  <div class="ac-nav-modal__box">
    <div class="ac-nav-modal__scroll">
      <p id="acNavChoiceTitle" class="ac-nav-modal__title">Google翻訳サイトを表示しますか？</p>
      <p class="ac-nav-modal__hint">選んだ言語で開きます。日本語の場合は翻訳なしで開きます。ロシア語カードでは下に追加リンクが出ます。</p>
      <div class="ac-nav-modal__btns">
        <button type="button" class="ac-nav-modal__btn ac-nav-modal__btn--primary" id="acNavBtnAc" data-ac-nav-dest="ac">audiocafe.tokyo</button>
        <button type="button" class="ac-nav-modal__btn ac-nav-modal__btn--primary" id="acNavBtnAcTop" data-ac-nav-dest="acTop">audiocafe.tokyo/top</button>
        <button type="button" class="ac-nav-modal__btn ac-nav-modal__btn--primary" id="acNavBtnAruaru" data-ac-nav-dest="aruaru">audiocafe.tokyo/aruaru</button>
        <button type="button" class="ac-nav-modal__btn ac-nav-modal__btn--primary" id="acNavBtnAruaruLady" data-ac-nav-dest="aruaruLady">audiocafe.tokyo/aruaru-lady</button>
        <button type="button" class="ac-nav-modal__btn ac-nav-modal__btn--primary" id="acNavBtnRakutenMobile" data-ac-nav-dest="rakutenMobile">📶 audiocafe.tokyo/rakuten-mobile</button>
        <button type="button" class="ac-nav-modal__btn ac-nav-modal__btn--primary" id="acNavBtnMixlist" data-ac-nav-dest="mixlist">📋 言語カード＆/top 要約LIST</button>
        <button type="button" class="ac-nav-modal__btn ac-nav-modal__btn--primary" id="acNavBtnAruaruTokyo" onclick="window.open('https://aruaru.tokyo/', '_blank', 'noopener')">🎲 aruaru.tokyo</button>
        <button type="button" class="ac-nav-modal__btn ac-nav-modal__btn--google" id="acNavBtnGoogleTrans">🌐 Google翻訳サイトへ移動</button>
        <div id="acNavExtraBtns" class="ac-nav-modal__extra" aria-live="polite"></div>
        <button type="button" class="ac-nav-modal__btn" id="acNavBtnCancel">元の画面に戻る</button>
      </div>
    </div>
  </div>
</div>


<footer class="footer">
  <p>Copyright &copy; 2025 <a href="https://audiocafe.tokyo/">audiocafe.tokyo</a>, Akiru Akiruno-City Tokyo Japan. All Rights Reserved.</p>
  <p>Powered by Google Translate</p>
</footer>

<script>
(function(){
"use strict";
var L=[
{g:"fa",n:"Persian",t:"\u0641\u0627\u0631\u0633\u06CC",a:"IRAN (Persian)",r:"Middle East",c:"The hills of Iran (Persia) are the root of the roots of religions, including Judaism, Christianity, Islam, Brahmanism, and Zoroastrianism.",d:"イラン（ペルシャ）の丘は、ユダヤ教、キリスト教、イスラム教、バラモン教、ゾロアスター教など宗教のルーツの中のルーツです。",cardLinks:[{href:"https://ameblo.jp/www-aon/entry-12969548131.html",label:"Iran is the cradle of religions such as Judaism."},{href:"https://ameblo.jp/www-aon/entry-12969547840.html",label:"イラン（ペルシャ）の丘は、ユダヤ教を始め宗教のルーツです。"},{href:"https://www.youtube.com/results?search_query=トランプがネタニヤフに激怒　イスラエルはレバノンへの攻撃を停止すべきだ　米イラン合意95％を阻むイスラエル　ネタニヤフ首相は自身のスキャンダル隠ぺいの為に戦争を起こしていますので問題です。",label:"トランプがネタニヤフに激怒　イスラエルはレバノンへの攻撃を停止すべきだ　米イラン合意95％を阻むイスラエル　ネタニヤフ首相は自身のスキャンダル隠ぺいの為に戦争を起こしていますので問題です。"},{href:"https://www.youtube.com/results?search_query=Trump+furious+at+Netanyahu+Israel+should+stop+attacking+Lebanon+US+Iran+deal+Netanyahu+scandal+coverup+war",label:"Trump is furious at Netanyahu: Israel should halt its attacks on Lebanon. Israel is blocking 95% of the US–Iran agreement. It is a serious problem that Prime Minister Netanyahu is waging war to cover up his own scandals."}],bioScroll:1,fc:"ir"},
{g:"ja",n:"Japanese",t:"\u65E5\u672C\u8A9E",a:"JAPAN",r:"Asia",c:"If the Japanese who speak Japanese—a hybrid of Hebrew and Sumerian—are the true Jews, then it would seem that Japan should govern Israel as well.\nIt is said that the ancestors of the Japanese were a mixture of the true Jews and Sumerians; the Ama people (Amur people), the royal lineage that ruled ancient Rome and ancient Greece; the chieftain called Ashiatouan—the origin of the name “Asia”—who long ago, through the Katakamuna, spread the concept of yin and yang (in and yo) to Korea and China, including a health practice of wearing T-shirts printed with the cosmic yin-yang; the Ainu people who crossed over to China and invented the kanji (Chinese characters); and lineages such as the Tenson-kōrin (the descent of the heavenly grandson).\n\nWhen the consumption tax was introduced, the corporate tax rate was about 40% at the time, and the tax was introduced on the premise that the corporate tax rate would eventually be lowered to about 20%. To abolish the consumption tax, it would be enough to raise the corporate tax back from about 40% to around 45% if that is still insufficient. If more revenue is still needed, you can push ahead with turning government offices and agencies into paperless, online-application websites through e-government (also called digital government), carry out large-scale reductions in the civil service, put government finances on a sounder footing, and then secure budgets for things such as: low birth rate and aging policies like Russia's program of giving away houses; the basic pension plus employee pension plus supplementary pension for all participants; making late-stage elderly medical care free for low- and middle-income groups; replacement budgets that cover all loan repayments when people become unemployed—including housing and car loans—plus free PCs; free internet providers and replacement budgets so smartphones and mobile bills are effectively free; and basic income.　　The Christian Bible states that the persecuted Jews fled to the far eastern edge of the earth, the land where the sun rises, an island nation. Japan's former Prime Minister Toshiki Kaifu's family lineage is descended from the Amur people (the Ama), who are themselves descendants of the royal families that ruled ancient Greece and ancient Rome.",d:"ヘブライ語とシュメール語のハイブリッドな日本語を話す日本人が真のユダヤ人ならイスラエルも日本が統治するべきだと思われます。\n日本人が真のユダヤ人とシュメール人と古代ローマと古代ギリシャを収めた王族のアマ人（アムール人）や、アジアの名の由来のアシアトウアンと言う族長でカタカムナと言う昔、陰と陽の考え方を韓国や中国にも広めて、宇宙の陰陽を印刷したＴシャツを着る健康法や中国に渡って漢字を発明したアイヌ人や、天孫降臨系などの混血が日本人の先祖と言われております。\n\n消費税が導入された時の法人税は当時約40％で法人税を将来約20％に下げる前提で、消費税が導入されました。消費税を撤廃するには、法人税を元の約40％から足りなければ45％くらいに引き上げれば良いのです。更に足りなければ、eガバメント、別名デジタルガバメントのお役所や政府のペーパーレス、オンライン申請などWEBサイト化を進めて、公務員の大幅なリストラを行ない、政府の財源の健全化を行ない、ロシアの様に家を一軒プレゼントする様な少子高齢化予算、全員加入の基礎年金＋厚生年金＋増額年金予算、後期高齢者医療制度の低所得層と中間所得層の無償化、失業時の住宅ローンや自動車ローンなど全てのローン返済の代替え返済予算やPC本体や、インターネットプロバイダー無償化やスマホ本体代金＋携帯電話利用料金の代替えで無償化や、ベーシックインカムなどの予算確保が可能となります。　　キリスト教の聖書には、迫害されたユダヤ人たちが、何処に逃げ延びたかが、「遥か東の果て。太陽昇る土地。島国。」と書いてあります。日本の海部俊樹元首相の家系はアムール人（アマ人）の末裔で、古代ギリシャや古代ローマを収めた王族の末裔です。",cardLinks:[{href:"https://ameblo.jp/www-aon/entry-12970014137.html",label:"235万円/月 デジタル庁次世代サービスグランドデザイン策定案件"},{href:"https://ameblo.jp/www-aon/entry-12970170838.html",label:"トンネルコンポスト方式で、ごみと生ごみを燃やさずに発酵させると、燃料と肥料が出来ます。燃やす前に排気口に日立造船のフィルターを施工しておくと水銀も回収出来ます。"},{href:"https://ameblo.jp/www-aon/entry-12970171082.html",label:"業務用の強力なマイクロ波を発生する電子レンジでゴミのプラスチックを石油にして販売して売り上げを出せます。"},{href:"https://ameblo.jp/www-aon/entry-12970171334.html",label:"燃えるごみとプラスチックごみから燃料ができます。"},{href:"https://ameblo.jp/www-aon/entry-12970171624.html",label:"スマホなど様々な産業廃棄物の灰から取れるレアアースのそれぞれ種類が違う様です。"},{href:"https://ameblo.jp/www-aon/entry-12970171769.html",label:"日本の海底の泥からレアアース"},{href:"https://aonceo.blogspot.com/2026/06/blog-post_18.html",label:"ヤマダホームとパナホームの シーリングレス(コーキングレス)のオプションでメンテナンスフリーに近い外壁を選べるそうなので教えて"},{href:"https://aonceo.blogspot.com/2026/05/7140-vs-vs.html",label:"パナソニックホームズ:震度7の地震を140回耐える実験をクリアし、繰り返しの地震に最強レベルの強さを誇る。 VS 大和ハウス(ジーヴォ):制震装置「グランデバイス」を搭載し、巨大地震や繰り返しの地震に強い。 VS ヤマダホーム では、メリット デメリットとどちらが優れていると思いますか? 5月 02, 2026"},{href:"https://ameblo.jp/www-aon/entry-12969811759.html",label:"ノーベル化学賞：空気から金（宝）を抽出するMOFの開発／京都大学特別教授・北川進"},{href:"https://ameblo.jp/www-aon/entry-12969862549.html",label:"核武装している国には、仕返しが怖いので核攻撃しないのが国際的な流れです。"},{href:"https://ameblo.jp/www-aon/entry-12969546249.html",label:"Japan Should Govern Israel."},{href:"https://ameblo.jp/www-aon/entry-12969546151.html",label:"日本人が真のユダヤ人なら平和の為にイスラエルの真の統治者になった方が良い理由。"},{href:"https://ameblo.jp/www-aon/entry-12970079689.html",label:"この世界が仮想現実である証拠がついに発見か...シミュレーション仮説で判明したこの宇宙の本当の正体とは【都市伝説】"},{href:"https://www.youtube.com/shorts/L9fnLxAzwuw",label:"山の上に貯水ダムを建設して日中の余剰電力で海水を巨大なポンプで山の上まで汲み、夕方は放流して発電します。"},{href:"https://www.youtube.com/watch?v=l1UGJ-iarug",label:"日本がついに海水から水素生成に成功！中性海水電解セル"},{href:"https://www.youtube.com/results?search_query=%E5%B8%B8%E6%B8%A9%E6%A0%B8%E8%9E%8D%E5%90%88%E3%80%80%E3%82%B9%E3%83%88%E3%83%BC%E3%83%96",label:"常温核融合　ストーブ"},{href:"https://www.youtube.com/watch?v=C8Szkx4ILwQ",label:"It is said that Japanese stone tablets and a massive UFO were excavated from underground near the Pyramids and the Sphinx in Egypt, as well as in the Inca region."},{href:"https://youtu.be/C8Szkx4ILwQ",label:"エジプトのピラミッドとスフィンクスとインカの地下から日本語の石板と巨大なUFOが発掘されたそうです。"},{href:"https://www.youtube.com/results?search_query=%E4%B8%96%E7%95%8C%E4%B8%AD%E3%81%A7%E3%82%B3%E3%82%B9%E3%83%97%E3%83%AC%E3%80%80%E3%82%B3%E3%83%9F%E3%82%B1%E3%80%80%E3%82%A2%E3%83%8B%E3%83%A1%E3%82%BD%E3%83%B3%E3%82%B0%E3%83%96%E3%83%BC%E3%83%A0%E3%80%80%E3%82%A2%E3%83%8B%E3%82%BD%E3%83%B3%E3%83%90%E3%83%BC",label:"Global Cosplay & Anime Song Boom (世界的コミケ、アニソンブーム)"},{href:"https://www.youtube.com/results?search_query=%E3%82%A4%E3%82%BF%E3%83%AA%E3%82%A2%E3%80%80%E3%83%95%E3%83%A9%E3%83%B3%E3%82%B9%E3%80%80%E3%83%89%E3%82%A4%E3%83%84%E3%80%80%E4%B8%96%E7%95%8C%E4%B8%AD%E3%81%A7%E7%A5%9E%E9%81%93%E3%83%96%E3%83%BC%E3%83%A0",label:"Italy, France, Germany — Shinto Boom Worldwide (イタリア フランス ドイツ 世界中で神道ブーム)"},{href:"https://www.youtube.com/watch?v=wi4itXp4p-I",label:"Birth of Bleaching-Resistant Coral (白化知らずのサンゴ誕生)"},{href:"https://www.youtube.com/watch?v=K_U6ln18KTo",label:"Research on Coral Resistant to Summer High Water Temperatures (夏場の高水温に強いサンゴの研究 日本財団 海と日本PROJECT in 沖縄県 2021)"},{href:"https://www.google.com/search?q=%E7%94%A3%E6%A5%AD%E5%BB%83%E6%A3%84%E7%89%A9%E3%81%AA%E3%81%A9%E3%81%AE%E7%89%B9%E6%AE%8A%E3%81%AA%E3%81%A9%E3%81%AE%E6%A7%98%E3%81%AA%E7%84%BC%E5%8D%B4%E7%81%B0%E3%81%8B%E3%82%89%E3%81%A9%E3%81%AE%E6%A7%98%E3%81%AA%E3%83%AC%E3%82%A2%E3%82%A2%E3%83%BC%E3%82%B9%E3%81%8C%E5%8F%96%E3%82%8C%E3%81%BE%E3%81%99%E3%81%8B%EF%BC%9F&udm=14",label:"産業廃棄物などの特殊などの様な焼却灰からどの様なレアアースが取れますか？"},{href:"https://youtu.be/2uK5VXtUlmc?si=gjMCWHhG74RxTkxv",label:"石炭から大量のレアアース！"},{href:"https://www.youtube.com/results?search_query=%E6%97%A5%E6%9C%AC%E3%81%AE%E6%B5%B7%E5%BA%95%E6%B3%A5%E6%B2%BC%E3%81%8B%E3%82%89%E3%83%AC%E3%82%A2%E3%82%A2%E3%83%BC%E3%82%B9",label:"日本の海底泥沼からレアアース"},{href:"https://www.youtube.com/results?search_query=%E6%97%A5%E6%9C%AC%E3%81%AE%E7%86%B1%E6%B0%B4%E9%89%B1%E5%BA%8A%E3%81%8B%E3%82%89%E9%87%91",label:"日本の熱水鉱床から金"},{href:"https://www.google.com/search?q=%E5%A1%A9%E5%8C%96%E6%B0%B4+%E3%81%8B%E3%82%89%E3%83%90%E3%82%AF%E3%83%86%E3%83%AA%E3%82%A2%E3%81%8C+%E7%84%A1%E5%AE%B3%E3%81%AA24%E9%87%91&udm=50",label:"Google AI モード：塩化水 からバクテリアが 無害な24金"},{href:"https://www.youtube.com/results?search_query=%E6%9D%B1%E8%8A%9D%E3%80%80%E7%96%91%E4%BC%BC%E9%87%8F%E5%AD%90%E3%82%B3%E3%83%B3%E3%83%94%E3%83%A5%E3%83%BC%E3%82%BF%E3%83%BC",label:"東芝　疑似量子コンピューター"},{href:"https://www.youtube.com/watch?v=xMUA_RvpgmQ",label:"電気代1万分の一　“脳型半導体”ニューロモルフィック"},{href:"https://www.youtube.com/watch?v=6-n_sn0T_nM",label:"次世代EUV光源"},{href:"https://www.youtube.com/watch?v=oZatV8bW4BU&t=0s",label:"小型・省エネEUV露光技術"},{href:"https://www.youtube.com/watch?v=ylAbOPUCZ18",label:"新型　EUV　沖縄"},{href:"https://www.youtube.com/results?search_query=%E5%8D%8A%E5%B0%8E%E4%BD%93%E3%80%80%E3%82%B9%E3%83%94%E3%83%B3%E3%83%88%E3%83%AD%E3%83%8B%E3%82%AF%E3%82%B9",label:"スピントロニクス"},{href:"https://www.youtube.com/results?search_query=MRAM",label:"MRAM"},{href:"https://www.youtube.com/results?search_query=SAIMEMORY",label:"SAIMEMORY"},{href:"https://www.youtube.com/results?search_query=%E3%83%A6%E3%83%8B%E3%83%95%E3%82%A1%E3%82%A4%E3%83%89%E3%83%A1%E3%83%A2%E3%83%AA",label:"Unified Memory"}],bioScroll:1,fc:"jp"},
{g:"ar",n:"Arabic (Egypt)",t:"\u0627\u0644\u0639\u0631\u0628\u064A\u0629 (\u0645\u0635\u0631)",a:"EGYPT",r:"Middle East",c:"It is said that Japanese stone tablets and a massive UFO were excavated from underground near the Pyramids and the Sphinx in Egypt, as well as in the Inca region. The Quran (Koran) of Islam was created by translating the Christian Bible into Arabic. The representative of the translators is the Muhammad brothers. The first thing that the people who translated the Bible into Arabic and created the Quran built in Islamic countries was Christian churches. When I was a student, I probably saw on NHK Channel 3 TV that, while that church was being cleaned, images of Christ, crosses, and similar items emerged from inside; I believe that should be broadcast on TV news around the world.\n\nMuslim believers around the world are now working to defeat the DS (Deep State), the Great Reset, and other genocide schemes that plan to destroy all of humanity other than Christians, Jews, and white people. To stop those who seek to destroy the world through misguided interpretations of the Holy Bible, what is spreading around the world right now — surpassing Christianity, Judaism, and Islam — is Japan’s Shinto faith in the eight million gods (yaoyorozu no kami), a nature-based religion, as well as the hidden-god Yahweh faith found in Japanese shrines. Surpassing even those is the growing global boom in the Japanese language (an ancient tongue that later influenced Sumerian and Hebrew), Japanese cuisine, visits to Shinto shrines, Buddhist temples, and hot springs in Nara and Kyoto, and the worldwide explosion of Japanese manga, anime, and gaming — with people passionately declaring that dressing up in costume as their favorite characters and singing anime songs in Japanese is their very reason for living. These are the heartfelt feelings of people all around the world who love Japanese culture with such fervor.\n\nOn top of all that, as Japan becomes a leader of initiatives for Asia and the world, it is our sincere hope that Iran, Iraq, Saudi Arabia, Dubai, Egypt, Asia, Russia, Ukraine, America, India, and all nations of the world will take each other’s hands, and that through love, courage, and friendship, the whole world will become a leader of global initiatives — through things like a YouTube video by a Japanese university professor who succeeded in greening the desert, and a YouTube video about the successful cultivation of coral that resists bleaching — so that environmental protection of the earth’s natural world may advance around the world, and so that through trade, online business, and other activities for the public good and national benefit, economies around the world may flourish.\n\nFurthermore, by making full use of smartphones, tablets, PCs, AI teachers, and rental servers to their fullest, let us reform and improve school education, and provide training for working adults, corporate training, IT, WEB, DATABASE, AI, semiconductor engineer development, English conversation education, Japanese language education, bookkeeping, accounting, and business management development, training for carpenters and first-class architects, and education for obtaining U.S. data scientist qualifications — so that we may cultivate people who are capable anywhere, leaving no one behind! Let us cultivate people of whom we can be proud anywhere, leaving no one behind!\n\nWhile protecting the earth’s natural environment and advancing economic development around the world, we look forward to the emergence of many internationally exemplary leaders and messiahs from all over the world. May our descendants prosper, and may all of humanity coexist and flourish together.",d:"エジプトのピラミッドとスフィンクスとインカの地下から日本語の石板と巨大なUFOが発掘されたそうです。キリスト教のバイブルをアラビア語に翻訳して出来たのがコーラン（クルアーン）です。翻訳者たちの代表がモハンマド兄弟です。バイブルをアラビア語に翻訳してコーランを作った人たちが、イスラム諸国に最初に建てたのはキリスト教会で、私が、学生の頃に見た、恐らくNHK ３CHのTVで、その教会を掃除中に中からキリストの絵や十字架などが出てきたので、世界中のTV NEWSで放送するべきだと思います。イスラム教の信者のムスリム達も、世界中で今、キリスト教やユダヤ教や白人以外の全人類を滅亡させる計画を立ててDSやグレートリセットなどの計画を立てているジェノサイド計画を打ち破る為にも、間違った解釈による聖書バイブルの通り世界を滅ぼそうと計画を阻止する為にも、キリスト教、ユダヤ教、イスラム教よりも、今世界中でブームの日本の神道の八百万の神と言う自然信仰や、神社の隠れた神のヤハウェ信仰でもあります。それを更に上回るのは、後のシュメール語とヘブライ語に影響を与えた古い言語である日本語の流行、日本食の流行、日本の奈良京都などの神社仏閣と日本食と温泉ツアーブーム。日本の漫画、アニメ、ゲームブームでそのキャラクターにコスチュームプレイしながら日本語でアニメソングを歌うのが生きがいだと連呼、豪語される強豪の日本文化を愛して下さっている世界中の方々の熱い思いで御座います。それらにプラスして。日本がアジアや世界のイニシアチブリーダーとなりイランやイラクやサウジアラビアやドバイやエジプトやアジアやロシアやウクライナやアメリカやインドなど世界中が手に手を取りあい、愛と勇気と友情によって世界中が世界のイニシアチブリーダーとなり、砂漠の緑化に成功した日本の大学の教授のYoutubeであったり。白くなりにくいサンゴの養殖に成功のYoutubeであったりして世界中で地球の自然環境保護と、世界中で貿易やオンラインビジネスなどの公益で国益で世界中の経済が発展します様に。そして、スマホ、タブレット、PCでAI先生やレンタルサーバーフル動員で、学校教育の改革改善、社会人研修、企業研修、IT、WEB、DATABASE、AI、半導体エンジニア育成、英会話教育、日本語教育、簿記会計や経営者育成、大工さんや一級建築士育成。アメリカのデーターサイエンティストの資格取得教育などで、何処に行っても通用する人材を落ちこぼれ無しに育成して参りましょう！何処に出しても恥ずかしくない人材を落ちこぼれ無しに育成して参りましょう！地球の自然環境保護と世界中が経済発展を行ないながら、世界中の中から国際的模範的指導者のメシアが大勢出てくる事に期待しております。子孫繁栄、共存共栄、人類共存で御座います。",cardLinks:[{href:"https://ameblo.jp/www-aon/entry-12968778177.html",label:"解明されてきたUFO技術３選 #雑学 #都市伝説 #宇宙"},{href:"https://youtube.com/shorts/hxhF1OSd-iE?si=ZY40jPCWA-_3xDMO",label:"解明されてきたUFO技術３選 YouTube Shorts"},{href:"https://youtu.be/C8Szkx4ILwQ?si=d89IMnIxO6SsnDYH",label:"YouTube"},{href:"https://www.youtube.com/results?search_query=%E7%A0%82%E6%BC%A0%E3%81%AE%E7%B7%91%E5%8C%96%E3%81%AB%E6%88%90%E5%8A%9F%E3%81%97%E3%81%9F%E6%97%A5%E6%9C%AC%E4%BA%BA%E6%95%99%E6%8E%88%E3%80%80%E5%A4%A7%E5%B1%B1%E4%BF%AE%E4%B8%80",label:"Japanese Professor Who Succeeded in Desert Greening — Shuichi Oyama (砂漠の緑化に成功した日本人教授　大山修一)"}],bioScroll:1,fc:"eg"},
{g:"en",n:"English",t:"English",a:"USA",r:"Americas",c:"666 is written as ‘WWW’ in Hebrew. Therefore, the 666 in biblical prophecy is not a mark on a person’s forehead but the header of a website. Likewise, 666 is not a mark on a person’s hand but a number hidden within barcode scanner readers. The Third Secret of Fatima is remarkably close in content to Japan’s Kadokawa anime ‘Genma Taisen’ (GENMATAISEN); this cannot be mere coincidence. The depiction of a magma-fire dragon erupting from a volcanic flow was a portrayal within an advanced animated world, not a depiction of a real-world nuclear war.",d:"666は、ヘブライ語でWWWになります。よって666は、予言の聖書の人間の額ではなく、ホームページのヘッダーであります。666は、予言の聖書の人間の手ではなく、バーコードスキャナーリーダーに隠れた数字でもあります。",cardLinks:[{href:"https://youtu.be/C8Szkx4ILwQ",label:"エジプトのピラミッドとスフィンクスとインカの地下から日本語の石板と巨大なUFOが発掘されたそうです。"},{href:"https://www.youtube.com/watch?v=C8Szkx4ILwQ",label:"It is said that Japanese stone tablets and a massive UFO were excavated from underground near the Pyramids and the Sphinx in Egypt, as well as in the Inca region."},{href:"https://www.youtube.com/results?search_query=%E3%82%AA%E3%82%A2%E3%82%B9%E3%83%9A",label:"『オアスペ（Oahspe）』は、1882年にアメリカの歯科医ジョン・ニューブローが書いたもので、5つの人種「五色人」の起源や、高度な技術を持ち、日本の古史古伝である『竹内文書』と、宇宙神や天空浮船、神々の日本降臨などが記載されており、それらを裏付ける、日本のご神域、ご聖域の岩に刻まれたペトログラフ、ペトログリフなどが御座います。オアスペは、ニューエイジの新世代のバイブルとされております。"},{href:"https://www.youtube.com/results?search_query=Oahspe",label:"‘Oahspe’ was written in 1882 by John Newbrough, an American dentist. It records the origin of the five races known as the ‘Goshikijin’ (Five-Colored Peoples), a people of advanced technology, and—together with Japan’s ancient text the ‘Takeuchi Documents’—it describes cosmic gods, heavenly floating ships, and the descent of the gods to Japan. These accounts are supported by petrographs and petroglyphs carved into the rocks of Japan’s sacred sites and divine domains. Oahspe is regarded as the Bible of the New Age, a scripture for the new generation."},{href:"https://ameblo.jp/www-aon/entry-12969528377.html",label:"UFO開示の新事実。2000年間人類を騙し続けた嘘とは？【 都市伝説 】"},{href:"https://ameblo.jp/www-aon/entry-12969528377.html",label:"New facts on UFO disclosure: What is the lie that has deceived humanity for 2,000 years? [Urban Legend]"},{href:"https://www.youtube.com/watch?v=Vm0HZ05omJc",label:"【UFOファイル公開】アメリカが隠してたものは？「消えた11人の科学者」…P47,P52の正体がヤバすぎる"},{href:"https://www.youtube.com/watch?v=Vm0HZ05omJc",label:"[UFO Files Released] What was America hiding? ‘The 11 Vanished Scientists’ — the shocking truth behind P47 and P52"},{href:"https://www.youtube.com/results?search_query=%E5%9C%B0%E7%90%83%E3%81%AE%E5%9C%B0%E8%BB%B8%E3%81%8C%E5%8F%8D%E8%BB%A2%E3%80%80%E3%83%9D%E3%83%BC%E3%83%AB%E3%82%B7%E3%83%95%E3%83%88",label:"地球の地軸が反転　ポールシフト"},{href:"https://www.youtube.com/results?search_query=Earth+axis+reversal+pole+shift",label:"Earth’s Axis Reversal — Pole Shift"},{href:"https://www.youtube.com/results?search_query=The+Great+Taking",label:"What is The Great Taking? How can it be prevented?"},{href:"https://www.youtube.com/results?search_query=%E3%82%B0%E3%83%AC%E3%83%BC%E3%83%88%E3%83%BB%E3%83%86%E3%82%A4%E3%82%AD%E3%83%B3%E3%82%B0",label:"グレート・テイキングとは？　それを防ぐには？"},{href:"https://www.google.com/search?q=What+is+The+Great+Taking%3F+How+can+it+be+prevented%3F&udm=50",label:"Google AI Mode (ENGLISH)：What is The Great Taking? How can it be prevented?"},{href:"https://www.google.com/search?q=%E3%82%B0%E3%83%AC%E3%83%BC%E3%83%88%E3%83%BB%E3%83%86%E3%82%A4%E3%82%AD%E3%83%B3%E3%82%B0%E3%81%A8%E3%81%AF%EF%BC%9F%E3%80%80%E3%81%9D%E3%82%8C%E3%82%92%E9%98%B2%E3%81%90%E3%81%AB%E3%81%AF%EF%BC%9F&udm=50",label:"Google AI モード（日本語）：グレート・テイキングとは？　それを防ぐには？"}],bioScroll:1,fc:"us"},
{g:"de",n:"German (Switzerland)",t:"Schweiz",a:"SWITZERLAND",r:"Europe",c:"Switzerland is known for its underground and pumped-storage hydroelectric power plants built deep inside the Alps. Surplus daytime electricity is used to pump water up to the mountaintops, and in the evening the water is released to generate power.",d:"スイスは、アルプスの地下深くに造られた地下発電所や揚水発電所で知られています。日中の余剰電力でポンプにより水を山の上まで汲み上げ、夕方に放流して発電します。",cardLinks:[{href:"https://www.youtube.com/watch?v=rTNp69jLD_A&t=0s",label:"スイス　地下　発電"}],bioScroll:1,fc:"ch"},
{g:"en",n:"English (Canada)",t:"Canada",a:"CANADA",r:"Americas",c:"Canada is home to the world-famous Niagara Falls, which straddles the border between Canada and the United States. The Canadian side offers the most spectacular panoramic views of the great Horseshoe Falls.",d:"カナダには、カナダとアメリカの国境にまたがる世界的に有名なナイアグラの滝があります。カナダ側からは、馬蹄形のホースシュー滝の最も雄大なパノラマを眺めることができます。",cardLinks:[{href:"https://www.youtube.com/results?search_query=%E3%82%AB%E3%83%8A%E3%83%80%E3%80%80%E3%83%8A%E3%82%A4%E3%82%A2%E3%82%B0%E3%83%A9",label:"カナダ　ナイアグラ"}],bioScroll:1,fc:"ca"},
{g:"ar",n:"Arabic (Iraq)",t:"\u0639\u0631\u0627\u0642\u064A\nArabic",p:"Republic of Iraq",a:"IRAQ (Arabic)",r:"Middle East",c:"The Quran (Koran) of Islam was created by translating the Christian Bible into Arabic. The representative of the translators is the Muhammad brothers.\n\nThe first thing that the people who translated the Bible into Arabic and created the Quran built in Islamic countries was Christian churches. When I was a student, I probably saw on NHK Channel 3 TV that, while that church was being cleaned, images of Christ, crosses, and similar items emerged from inside; I believe that should be broadcast on TV news around the world.",d:"キリスト教のバイブルをアラビア語に翻訳して出来たのがコーラン（クルアーン）です。翻訳者たちの代表がモハンマド兄弟です。\n\nバイブルをアラビア語に翻訳してコーランを作った人たちが、イスラム諸国に最初に建てたのはキリスト教会で、私が、学生の頃に見た、恐らくNHK ３CHのTVで、その教会を掃除中に中からキリストの絵や十字架などが出てきたので、世界中のTV NEWSで放送するべきだと思います。",cardLinks:[{href:"https://www.youtube.com/results?search_query=%E4%B8%96%E7%95%8C%E4%B8%AD%E3%81%A7%E3%82%B3%E3%82%B9%E3%83%97%E3%83%AC%E3%80%80%E3%82%B3%E3%83%9F%E3%82%B1%E3%80%80%E3%82%A2%E3%83%8B%E3%83%A1%E3%82%BD%E3%83%B3%E3%82%B0%E3%83%96%E3%83%BC%E3%83%A0%E3%80%80%E3%82%A2%E3%83%8B%E3%82%BD%E3%83%B3%E3%83%90%E3%83%BC",label:"Global Cosplay & Anime Song Boom (世界的コミケ、アニソンブーム)"},{href:"https://www.youtube.com/results?search_query=%E3%82%A4%E3%82%BF%E3%83%AA%E3%82%A2%E3%80%80%E3%83%95%E3%83%A9%E3%83%B3%E3%82%B9%E3%80%80%E3%83%89%E3%82%A4%E3%83%84%E3%80%80%E4%B8%96%E7%95%8C%E4%B8%AD%E3%81%A7%E7%A5%9E%E9%81%93%E3%83%96%E3%83%BC%E3%83%A0",label:"Italy, France, Germany — Shinto Boom Worldwide (イタリア フランス ドイツ 世界中で神道ブーム)"}],bioScroll:1,fc:"iq"},
{g:"ru",n:"Russian",t:"\u0420\u0443\u0441\u0441\u043A\u0438\u0439",a:"RUSSIA",r:"Europe",c:"The Russia–Ukraine war was brought about by then U.S. President Biden and his younger son. President Putin has indicated that, under certain conditions, he is prepared to end the war at any time.",d:"\u30ED\u30B7\u30A2\u3068\u30A6\u30AF\u30E9\u30A4\u30CA\u6226\u4E89\u306F\u3001\u5F53\u6642\u306E\u30A2\u30E1\u30EA\u30AB\u306E\u30D0\u30A4\u30C7\u30F3\u5143\u5927\u7D71\u9818\u3068\u6B21\u7537\u304C\u8D77\u3053\u3057\u305F\u3082\u306E\u3067\u3059\u3002\u30D7\u30FC\u30C1\u30F3\u5927\u7D71\u9818\u306F\u3001\u4E00\u5B9A\u306E\u6761\u4EF6\u306E\u5143\u306A\u3089\u3044\u3064\u3067\u3082\u6226\u4E89\u3092\u7D42\u7D50\u3059\u308B\u6E96\u5099\u304C\u3042\u308B\u3068\u8A00\u3063\u3066\u3044\u308B\u3088\u3046\u3067\u3059\u3002",cardLinks:[{href:"https://aon.tokyo/russia",label:"russia"},{href:"https://chatgpt.com/share/6a04d47a-6b0c-8323-8f1c-a70aeb1bfde6",label:"ChatGPT 共有"}],bioScroll:1,fc:"ru"},
{g:"zh-CN",n:"Chinese (Simplified)",t:"\u7B80\u4F53\u4E2D\u6587",a:"CHINA",r:"Asia",c:"Japan's Imperial Family is also known as the Hata clan (HATASHI), who came to Japan and built shrines to worship the hidden God Yahweh (YHWH), including the Oosake Shrine (大避) dedicated to King David and the Inari Shrine (稲荷, INARI = INRI) dedicated to Christ. The Japanese Imperial Family (Hata clan), as a hybrid of Jewish and Sumerian people, ruled ancient China and reigned as the First Emperor of Qin (秦の始皇帝). Their ancestors were the Pharaohs of Egypt, and their forefathers belonged to the families of Abraham and Noah.",d:"日本の天皇家は、秦氏（HATASHI）でもあり、日本に渡来して隠れた神ヤハウェ（YHWH）を祭る神社を建設し、ダビデを祭る大避（OOSAKE）神社や、キリストを祭る稲荷（INARIをINRI）神社なども御座います。日本の天皇家（秦氏）は、中国では、ユダヤ人とシュメール人のハイブリッド人として古代中国を牛耳り支配して秦の始皇帝として君臨し、その先祖はエジプトのファラオであり、その先祖はアブラハムやノアのファミリーで御座います。",bioScroll:1,fc:"cn"},
{g:"ko",n:"Korean",t:"\uD55C\uAD6D\uC5B4",a:"KOREA",r:"Asia",c:"During the Second World War, Korea, which had been defeated by Japan, lived in constant fear of war from powers such as China and Russia, while ordinary people were destitute and lived in deep poverty. Time and again, Koreans appealed to the Japanese government for things such as: reform of a society that was contemptuous of women and in which men enjoyed excessive advantages; abolition of status systems such as Korea's yangban (the yangban elite); river control and flood works; dam and reservoir projects; construction of subways, bridges, and tunnels; building of schools and hospitals; and creating Hangul textbooks. The Japanese government accepted these requests, and the Japan–Korea annexation was carried out. Thereafter, the yangban and others distributed wealth they had accumulated to ordinary people, and [those elites] took part in the overall improvement of living infrastructure—including road building in Korea—that the Korean government had asked the Japanese government to undertake.　　The Asia clan, after which the name 'Asia' is derived, was led by chieftain Asia-Touan, an ancestor of Ashiya Doman, who once dueled with Abe no Seimei. He is the founder of Onmyodo (the Way of Yin and Yang), which was transmitted from Japan to Korea as the Eight Trigrams (Bagua / Palgwae). There is also a health practice of printing the Katakamuna script of the Katakamuna civilization onto shirts and wearing them.",d:"第二次世界大戦当時、日本に敗戦した韓国は、中国やロシアなどからの戦争におびえながら、一般人が貧乏で生活貧困で、日本政府に、女性蔑視の男性が有利すぎる社会の改善。朝鮮の両班（ヤンバン）などの身分制度廃止や、河川の治水事業や、ダムの貯水事業や、地下鉄や橋の建設やトンネルの建設や、学校や病院の建設や、ハングルの教科書を作る話などを、何度も何度も、日本政府にお願いがあり、それを日本政府が引き受けて日韓併合が行われました。そして。両班などが、蓄えていた資産を一般人に分け与えたり、朝鮮の道路整備など韓国政府から日本政府に、お願いのあった生活インフラ全般の整備にあたりました。アジアの名の由来のアシア族は族長アシアトウアンで、安倍晴明（あべのせいめい）と対決した芦屋道満（あしやどうまん）の先祖で陰陽道の元祖で韓国には日本から八卦として伝わりました。カタカムナ文明のカタカムナ文字を印刷してシャツに貼る健康法も御座います。",bioScroll:1,fc:"kr"},
{g:"zh-TW",n:"Chinese (Traditional)",t:"\u7E41\u9AD4\u4E2D\u6587",a:"TAIWAN",r:"Asia",c:"Taiwan",fc:"tw"},
{g:"et",n:"Estonian",t:"Eesti",a:"ESTONIA",r:"Europe",c:"Estonia e-Government",fc:"ee"},
{g:"az",n:"Azerbaijani",t:"Az\u0259rbaycan",a:"AZERBAIJAN",r:"Asia",c:"Azerbaijan e-Government",fc:"az"},
{g:"hi",n:"Hindi",t:"\u0939\u093F\u0928\u094D\u0926\u0940",a:"INDIA",r:"Asia",c:"India",fc:"in"},
{g:"ar",n:"Arabic",t:"\u0627\u0644\u0639\u0631\u0628\u064A\u0629",a:"ARAB",r:"Middle East",c:"Saudi Arabia",fc:"sa"},
{g:"uk",n:"Ukrainian",t:"\u0423\u043A\u0440\u0430\u0457\u043D\u0441\u044C\u043A\u0430",a:"UKR",r:"Europe",c:"Ukraine",fc:"ua"},
{g:"it",n:"Italian",t:"Italiano",a:"ITALY",r:"Europe",c:"Italy",fc:"it"},
{g:"fr",n:"French",t:"Fran\u00E7ais",a:"FRANCE",r:"Europe",c:"France",fc:"fr"},
{g:"de",n:"German",t:"Deutsch",a:"GER",r:"Europe",c:"Germany",fc:"de"},
{g:"es",n:"Spanish (Mexico)",t:"Espa\u00F1ol (M\u00E9xico)",a:"MEXICO",r:"Americas",c:"Mexico",fc:"mx"},
{g:"pt",n:"Portuguese (Brazil)",t:"Portugu\u00EAs (Brasil)",a:"BRAZIL",r:"Americas",c:"Brazil",fc:"br"},
{g:"en",n:"English (UK)",t:"English (UK)",a:"UK",r:"Europe",c:"United Kingdom",fc:"gb"},
{g:"es",n:"Spanish",t:"Espa\u00F1ol",a:"SPAIN",r:"Europe",c:"Spain",fc:"es"},
{g:"pt",n:"Portuguese",t:"Portugu\u00EAs",a:"PORT",r:"Europe",c:"Portugal",fc:"pt"},
{g:"nl",n:"Dutch",t:"Nederlands",a:"NLD",r:"Europe",c:"Netherlands",fc:"nl"},
{g:"pl",n:"Polish",t:"Polski",a:"POLAND",r:"Europe",c:"Poland",fc:"pl"},
{g:"sv",n:"Swedish",t:"Svenska",a:"SWEDEN",r:"Europe",c:"Sweden",fc:"se"},
{g:"da",n:"Danish",t:"Dansk",a:"DEN",r:"Europe",c:"Denmark",fc:"dk"},
{g:"fi",n:"Finnish",t:"Suomi",a:"FIN",r:"Europe",c:"Finland",fc:"fi"},
{g:"no",n:"Norwegian",t:"Norsk",a:"NOR",r:"Europe",c:"Norway",fc:"no"},
{g:"cs",n:"Czech",t:"\u010Ce\u0161tina",a:"CZECH",r:"Europe",c:"Czech Republic",fc:"cz"},
{g:"sk",n:"Slovak",t:"Sloven\u010Dina",a:"SLOVAK",r:"Europe",c:"Slovakia",fc:"sk"},
{g:"hu",n:"Hungarian",t:"Magyar",a:"HUN",r:"Europe",c:"Hungary",fc:"hu"},
{g:"ro",n:"Romanian",t:"Rom\u00E2n\u0103",a:"ROM",r:"Europe",c:"Romania",fc:"ro"},
{g:"bg",n:"Bulgarian",t:"\u0411\u044A\u043B\u0433\u0430\u0440\u0441\u043A\u0438",a:"BUL",r:"Europe",c:"Bulgaria",fc:"bg"},
{g:"el",n:"Greek",t:"\u0395\u03BB\u03BB\u03B7\u03BD\u03B9\u03BA\u03AC",a:"GREECE",r:"Europe",c:"Greece",fc:"gr"},
{g:"hr",n:"Croatian",t:"Hrvatski",a:"CRO",r:"Europe",c:"Croatia",fc:"hr"},
{g:"sr",n:"Serbian",t:"\u0421\u0440\u043F\u0441\u043A\u0438",a:"SERBIA",r:"Europe",c:"Serbia",fc:"rs"},
{g:"sl",n:"Slovenian",t:"Sloven\u0161\u010Dina",a:"SVN",r:"Europe",c:"Slovenia",fc:"si"},
{g:"lv",n:"Latvian",t:"Latvie\u0161u",a:"LATVIA",r:"Europe",c:"Latvia",fc:"lv"},
{g:"lt",n:"Lithuanian",t:"Lietuvi\u0173",a:"LITH",r:"Europe",c:"Lithuania",fc:"lt"},
{g:"be",n:"Belarusian",t:"\u0411\u0435\u043B\u0430\u0440\u0443\u0441\u043A\u0430\u044F",a:"BLR",r:"Europe",c:"Belarus",fc:"by"},
{g:"is",n:"Icelandic",t:"\u00CDslenska",a:"ICE",r:"Europe",c:"Iceland",fc:"is"},
{g:"ga",n:"Irish",t:"Gaeilge",a:"IRE",r:"Europe",c:"Ireland",fc:"ie"},
{g:"cy",n:"Welsh",t:"Cymraeg",a:"WALES",r:"Europe",c:"Wales",fc:"gb-wls"},
{g:"gd",n:"Scots Gaelic",t:"G\u00E0idhlig",a:"SCOT",r:"Europe",c:"Scotland",fc:"gb-sct"},
{g:"mt",n:"Maltese",t:"Malti",a:"MALTA",r:"Europe",c:"Malta",fc:"mt"},
{g:"sq",n:"Albanian",t:"Shqip",a:"ALB",r:"Europe",c:"Albania",fc:"al"},
{g:"mk",n:"Macedonian",t:"\u041C\u0430\u043A\u0435\u0434\u043E\u043D\u0441\u043A\u0438",a:"MACED",r:"Europe",c:"North Macedonia",fc:"mk"},
{g:"bs",n:"Bosnian",t:"Bosanski",a:"BOSNIA",r:"Europe",c:"Bosnia and Herzegovina",fc:"ba"},
{g:"lb",n:"Luxembourgish",t:"L\u00EBtzebuergesch",a:"LUX",r:"Europe",c:"Luxembourg",fc:"lu"},
{g:"ca",n:"Catalan",t:"Catal\u00E0",a:"CAT",r:"Europe",c:"Spain (Catalonia)",fc:"es"},
{g:"gl",n:"Galician",t:"Galego",a:"GAL",r:"Europe",c:"Spain (Galicia)",fc:"es"},
{g:"eu",n:"Basque",t:"Euskara",a:"BASQUE",r:"Europe",c:"Spain (Basque Country)",fc:"es"},
{g:"fy",n:"Frisian",t:"Frysk",a:"FRIES",r:"Europe",c:"Netherlands (Friesland)",fc:"nl"},
{g:"co",n:"Corsican",t:"Corsu",a:"CORS",r:"Europe",c:"France (Corsica)",fc:"fr"},
{g:"eo",n:"Esperanto",t:"Esperanto",a:"ESPR",r:"Europe",c:"International",fc:"eu"},
{g:"la",n:"Latin",t:"Latina",a:"LATIN",r:"Europe",c:"Vatican City",fc:"va"},
{g:"oc",n:"Occitan",t:"Occitan",a:"OCC",r:"Europe",c:"France (Occitania)",fc:"fr"},
{g:"br",n:"Breton",t:"Brezhoneg",a:"BRETON",r:"Europe",c:"France (Brittany)",fc:"fr"},
{g:"ka",n:"Georgian",t:"\u10E5\u10D0\u10E0\u10D7\u10E3\u10DA\u10D8",a:"GEO",r:"Europe",c:"Georgia",fc:"ge"},
{g:"hy",n:"Armenian",t:"\u0540\u0561\u0575\u0565\u0580\u0565\u0576",a:"ARM",r:"Europe",c:"Armenia",fc:"am"},
{g:"tt",n:"Tatar",t:"\u0422\u0430\u0442\u0430\u0440\u0447\u0430",a:"TATAR",r:"Europe",c:"Russia (Tatarstan)",fc:"ru"},
{g:"ba",n:"Bashkir",t:"\u0411\u0430\u0448\u04A1\u043E\u0440\u0442",a:"BASH",r:"Europe",c:"Russia (Bashkortostan)",fc:"ru"},
{g:"cv",n:"Chuvash",t:"\u0427\u04D1\u0432\u0430\u0448",a:"CHUV",r:"Europe",c:"Russia (Chuvashia)",fc:"ru"},
{g:"yi",n:"Yiddish",t:"\u05D9\u05D9\u05B4\u05D3\u05D9\u05E9",a:"YIDSH",r:"Europe",c:"Israel",fc:"il"},
{g:"tr",n:"Turkish",t:"T\u00FCrk\u00E7e",a:"TURKEY",r:"Middle East",c:"Turkey",fc:"tr"},
{g:"iw",n:"Hebrew",t:"\u05E2\u05D1\u05E8\u05D9\u05EA",a:"ISR",r:"Middle East",c:"Israel",fc:"il"},
{g:"ur",n:"Urdu",t:"\u0627\u0631\u062F\u0648",a:"PAK",r:"Middle East",c:"Pakistan",fc:"pk"},
{g:"ps",n:"Pashto",t:"\u067E\u069A\u062A\u0648",a:"AFGHAN",r:"Middle East",c:"Afghanistan",fc:"af"},
{g:"ku",n:"Kurdish (Kurmanji)",t:"Kurd\u00EE",a:"KURD",r:"Middle East",c:"Iraq / Turkey",fc:"iq"},
{g:"ckb",n:"Kurdish (Sorani)",t:"\u0633\u06C6\u0631\u0627\u0646\u06CC",a:"KURD",r:"Middle East",c:"Iraq",fc:"iq"},
{g:"kk",n:"Kazakh",t:"\u049A\u0430\u0437\u0430\u049B",a:"KAZAK",r:"Middle East",c:"Kazakhstan",fc:"kz"},
{g:"ky",n:"Kyrgyz",t:"\u041A\u044B\u0440\u0433\u044B\u0437\u0447\u0430",a:"KYRGYZ",r:"Middle East",c:"Kyrgyzstan",fc:"kg"},
{g:"uz",n:"Uzbek",t:"O\u02BBzbek",a:"UZBEK",r:"Middle East",c:"Uzbekistan",fc:"uz"},
{g:"tg",n:"Tajik",t:"\u0422\u043E\u04B7\u0438\u043A\u04E3",a:"TAJIK",r:"Middle East",c:"Tajikistan",fc:"tj"},
{g:"tk",n:"Turkmen",t:"T\u00FCrkmen",a:"TURKM",r:"Middle East",c:"Turkmenistan",fc:"tm"},
{g:"bn",n:"Bengali",t:"\u09AC\u09BE\u0982\u09B2\u09BE",a:"BANGLA",r:"Asia",c:"Bangladesh",fc:"bd"},
{g:"ta",n:"Tamil",t:"\u0BA4\u0BAE\u0BBF\u0BB4\u0BCD",a:"TAMIL",r:"Asia",c:"India (Tamil Nadu)",fc:"in"},
{g:"te",n:"Telugu",t:"\u0C24\u0C46\u0C32\u0C41\u0C17\u0C41",a:"TELUGU",r:"Asia",c:"India (Andhra Pradesh)",fc:"in"},
{g:"ml",n:"Malayalam",t:"\u0D2E\u0D32\u0D2F\u0D3E\u0D33\u0D02",a:"KERALA",r:"Asia",c:"India (Kerala)",fc:"in"},
{g:"kn",n:"Kannada",t:"\u0C95\u0CA8\u0CCD\u0CA8\u0CA1",a:"KANNAD",r:"Asia",c:"India (Karnataka)",fc:"in"},
{g:"gu",n:"Gujarati",t:"\u0A97\u0AC1\u0A9C\u0AB0\u0ABE\u0AA4\u0AC0",a:"GUJAR",r:"Asia",c:"India (Gujarat)",fc:"in"},
{g:"mr",n:"Marathi",t:"\u092E\u0930\u093E\u0920\u0940",a:"MARATH",r:"Asia",c:"India (Maharashtra)",fc:"in"},
{g:"pa",n:"Punjabi",t:"\u0A2A\u0A70\u0A1C\u0A3E\u0A2C\u0A40",a:"PUNJAB",r:"Asia",c:"India (Punjab)",fc:"in"},
{g:"or",n:"Odia",t:"\u0B13\u0B21\u0B3C\u0B3F\u0B06",a:"ODISHA",r:"Asia",c:"India (Odisha)",fc:"in"},
{g:"ne",n:"Nepali",t:"\u0928\u0947\u092A\u093E\u0932\u0940",a:"NEPAL",r:"Asia",c:"Nepal",fc:"np"},
{g:"si",n:"Sinhala",t:"\u0DC3\u0DD2\u0D82\u0DC4\u0DBD",a:"LANKA",r:"Asia",c:"Sri Lanka",fc:"lk"},
{g:"as",n:"Assamese",t:"\u0985\u09B8\u09AE\u09C0\u09AF\u09BC\u09BE",a:"ASSAM",r:"Asia",c:"India (Assam)",fc:"in"},
{g:"sd",n:"Sindhi",t:"\u0633\u0646\u068C\u064A",a:"SINDH",r:"Asia",c:"Pakistan (Sindh)",fc:"pk"},
{g:"doi",n:"Dogri",t:"\u0921\u094B\u0917\u0930\u0940",a:"DOGRI",r:"Asia",c:"India (Jammu)",fc:"in"},
{g:"bho",n:"Bhojpuri",t:"\u092D\u094B\u091C\u092A\u0941\u0930\u0940",a:"BHOJP",r:"Asia",c:"India (Bihar)",fc:"in"},
{g:"mai",n:"Maithili",t:"\u092E\u0948\u0925\u093F\u0932\u0940",a:"MAITH",r:"Asia",c:"India (Bihar)",fc:"in"},
{g:"gom",n:"Konkani",t:"\u0915\u094B\u0902\u0915\u0923\u0940",a:"GOA",r:"Asia",c:"India (Goa)",fc:"in"},
{g:"sa",n:"Sanskrit",t:"\u0938\u0902\u0938\u094D\u0915\u0943\u0924\u092E\u094D",a:"SANSKR",r:"Asia",c:"India",fc:"in"},
{g:"dv",n:"Divehi",t:"\u078B\u07A8\u0788\u07AC\u0780\u07A8",a:"MALDIV",r:"Asia",c:"Maldives",fc:"mv"},
{g:"th",n:"Thai",t:"\u0E44\u0E17\u0E22",a:"THAI",r:"Asia",c:"Thailand",fc:"th"},
{g:"vi",n:"Vietnamese",t:"Ti\u1EBFng Vi\u1EC7t",a:"VIET",r:"Asia",c:"Vietnam",fc:"vn"},
{g:"id",n:"Indonesian",t:"Bahasa Indonesia",a:"INDO",r:"Asia",c:"Indonesia",fc:"id"},
{g:"ms",n:"Malay",t:"Bahasa Melayu",a:"MALAY",r:"Asia",c:"Malaysia",fc:"my"},
{g:"tl",n:"Filipino",t:"Filipino",a:"PHIL",r:"Asia",c:"Philippines",fc:"ph"},
{g:"km",n:"Khmer",t:"\u1781\u17D2\u1798\u17C2\u179A",a:"KHMER",r:"Asia",c:"Cambodia",fc:"kh"},
{g:"lo",n:"Lao",t:"\u0EA5\u0EB2\u0EA7",a:"LAO",r:"Asia",c:"Laos",fc:"la"},
{g:"my",n:"Myanmar (Burmese)",t:"\u1017\u1019\u102C",a:"MYANM",r:"Asia",c:"Myanmar",fc:"mm"},
{g:"jw",n:"Javanese",t:"Jawa",a:"JAVA",r:"Asia",c:"Indonesia (Java)",fc:"id"},
{g:"su",n:"Sundanese",t:"Basa Sunda",a:"SUNDA",r:"Asia",c:"Indonesia (Sunda)",fc:"id"},
{g:"ceb",n:"Cebuano",t:"Cebuano",a:"CEBU",r:"Asia",c:"Philippines (Cebu)",fc:"ph"},
{g:"ilo",n:"Iloko",t:"Iloko",a:"ILOKO",r:"Asia",c:"Philippines (Ilocos)",fc:"ph"},
{g:"hil",n:"Hiligaynon",t:"Hiligaynon",a:"HILIG",r:"Asia",c:"Philippines (Visayas)",fc:"ph"},
{g:"hmn",n:"Hmong",t:"Hmoob",a:"HMONG",r:"Asia",c:"Laos / Vietnam",fc:"la"},
{g:"yue",n:"Cantonese",t:"\u7CB5\u8A9E",a:"HK",r:"Asia",c:"Hong Kong",fc:"hk"},
{g:"mn",n:"Mongolian",t:"\u041C\u043E\u043D\u0433\u043E\u043B",a:"MONGOL",r:"Asia",c:"Mongolia",fc:"mn"},
{g:"ug",n:"Uyghur",t:"\u0626\u06C7\u064A\u063A\u06C7\u0631\u0686\u06D5",a:"UYGHUR",r:"Asia",c:"China (Xinjiang)",fc:"cn"},
{g:"sw",n:"Swahili",t:"Kiswahili",a:"SWAHL",r:"Africa",c:"Tanzania / Kenya",fc:"tz"},
{g:"am",n:"Amharic",t:"\u12A0\u121B\u122D\u129B",a:"ETHIO",r:"Africa",c:"Ethiopia",fc:"et"},
{g:"ha",n:"Hausa",t:"Hausa",a:"HAUSA",r:"Africa",c:"Nigeria",fc:"ng"},
{g:"ig",n:"Igbo",t:"Igbo",a:"IGBO",r:"Africa",c:"Nigeria",fc:"ng"},
{g:"yo",n:"Yoruba",t:"Yor\u00F9b\u00E1",a:"YORUBA",r:"Africa",c:"Nigeria",fc:"ng"},
{g:"zu",n:"Zulu",t:"isiZulu",a:"ZULU",r:"Africa",c:"South Africa",fc:"za"},
{g:"xh",n:"Xhosa",t:"isiXhosa",a:"XHOSA",r:"Africa",c:"South Africa",fc:"za"},
{g:"af",n:"Afrikaans",t:"Afrikaans",a:"SAFR",r:"Africa",c:"South Africa",fc:"za"},
{g:"sn",n:"Shona",t:"chiShona",a:"ZIM",r:"Africa",c:"Zimbabwe",fc:"zw"},
{g:"ny",n:"Chichewa",t:"Chichewa",a:"MALAWI",r:"Africa",c:"Malawi",fc:"mw"},
{g:"so",n:"Somali",t:"Soomaaliga",a:"SOMALI",r:"Africa",c:"Somalia",fc:"so"},
{g:"mg",n:"Malagasy",t:"Malagasy",a:"MADAG",r:"Africa",c:"Madagascar",fc:"mg"},
{g:"rw",n:"Kinyarwanda",t:"Kinyarwanda",a:"RWANDA",r:"Africa",c:"Rwanda",fc:"rw"},
{g:"st",n:"Sesotho",t:"Sesotho",a:"LESOTO",r:"Africa",c:"Lesotho",fc:"ls"},
{g:"lg",n:"Luganda",t:"Oluganda",a:"UGANDA",r:"Africa",c:"Uganda",fc:"ug"},
{g:"om",n:"Oromo",t:"Afaan Oromoo",a:"OROMO",r:"Africa",c:"Ethiopia",fc:"et"},
{g:"ti",n:"Tigrinya",t:"\u1275\u130D\u122D\u129B",a:"ERITR",r:"Africa",c:"Eritrea",fc:"er"},
{g:"ln",n:"Lingala",t:"Ling\u00E1la",a:"CONGO",r:"Africa",c:"DR Congo",fc:"cd"},
{g:"bm",n:"Bambara",t:"Bamanankan",a:"MALI",r:"Africa",c:"Mali",fc:"ml"},
{g:"ee",n:"Ewe",t:"E\u028Begbe",a:"GHANA",r:"Africa",c:"Ghana",fc:"gh"},
{g:"ak",n:"Twi (Akan)",t:"Twi",a:"TWI",r:"Africa",c:"Ghana",fc:"gh"},
{g:"nso",n:"Northern Sotho",t:"Sepedi",a:"SEPEDI",r:"Africa",c:"South Africa",fc:"za"},
{g:"ts",n:"Tsonga",t:"Xitsonga",a:"TSONGA",r:"Africa",c:"South Africa",fc:"za"},
{g:"tn",n:"Tswana",t:"Setswana",a:"BOTSWA",r:"Africa",c:"Botswana",fc:"bw"},
{g:"ss",n:"Swati",t:"siSwati",a:"ESWAT",r:"Africa",c:"Eswatini",fc:"sz"},
{g:"nr",n:"Ndebele (South)",t:"isiNdebele",a:"NDEB",r:"Africa",c:"South Africa",fc:"za"},
{g:"ht",n:"Haitian Creole",t:"Krey\u00F2l ayisyen",a:"HAITI",r:"Americas",c:"Haiti",fc:"ht"},
{g:"gn",n:"Guarani",t:"Ava\u00F1e'\u1EBD",a:"PARA",r:"Americas",c:"Paraguay",fc:"py"},
{g:"qu",n:"Quechua",t:"Runasimi",a:"PERU",r:"Americas",c:"Peru",fc:"pe"},
{g:"ay",n:"Aymara",t:"Aymar aru",a:"BOLIV",r:"Americas",c:"Bolivia",fc:"bo"},
{g:"haw",n:"Hawaiian",t:"\u02BB\u014Clelo Hawai\u02BBi",a:"HAWAII",r:"Americas",c:"USA (Hawaii)",fc:"us"},
{g:"mi",n:"Maori",t:"Te Reo M\u0101ori",a:"NZ",r:"Pacific",c:"New Zealand",fc:"nz"},
{g:"sm",n:"Samoan",t:"Gagana Samoa",a:"SAMOA",r:"Pacific",c:"Samoa",fc:"ws"},
{g:"fj",n:"Fijian",t:"Na Vosa Vakaviti",a:"FIJI",r:"Pacific",c:"Fiji",fc:"fj"}
];

// ミックスリスト用にLをグローバルに公開
try { window.__AC_LANG_DATA__ = L; } catch(e){}

var REGIONS=["Asia","Europe","Americas","Middle East","Africa","Pacific"];
var REGION_LABELS={
  "Asia":"Asia",
  "Europe":"Europe",
  "Americas":"Americas",
  "Middle East":"Middle East & Central Asia",
  "Africa":"Africa",
  "Pacific":"Pacific"
};
var ABC_KEY="ABC";
var ABC_LABEL="ABC (A-Z)";

// ★翻訳機能のバージョン (キャッシュ確認用): v2026-04-26-A
function makeUrl(gc){
  if (gc === "ja") return "/?lang=ja";

  return "/?lang=" + encodeURIComponent(gc) + "#translateto=" + encodeURIComponent(gc);
}

/** 言語カードモーダル用: ルート
 * BUG修正: ?lang=XX を渡すと翻訳LISTが表示されるため、
 * Google翻訳プロキシURL経由で audiocafe.tokyo を翻訳表示する。
 * 日本語の場合のみ素のURLを使用。
 */
function makeAcNavAudiocafeRoot(gc){
  if (gc === "ja") return "https://audiocafe.tokyo/?lang=ja";
  return "https://translate.google.com/translate?sl=ja&tl=" + encodeURIComponent(gc) + "&u=" + encodeURIComponent("https://audiocafe.tokyo/");
}
/** 言語カードモーダル用: /top/ 静的ページ (top/index.html) */
function makeAcNavRaysoftTop(gc){
  if (gc === "ja") return "https://audiocafe.tokyo/top/?lang=ja";
  return "https://audiocafe.tokyo/top/?lang=" + encodeURIComponent(gc) + "#translateto=" + encodeURIComponent(gc);
}
function isAcNavTopPathname(pathname){
  var p = (pathname || "").replace(/\/+$/,"") || "/";
  return p === "/top" || p.indexOf("/top/") === 0;
}
function guardAcNavRootHref(href, gc){
  try{
    var u = new URL(href, "https://audiocafe.tokyo/");
    if(isAcNavTopPathname(u.pathname)) return makeAcNavAudiocafeRoot(gc || "ja");
    if(u.pathname === "/index.php" && u.searchParams.get("lang")) return makeAcNavAudiocafeRoot(gc || "ja");
    return href;
  }catch(e){
    return makeAcNavAudiocafeRoot(gc || "ja");
  }
}
// ★ [v23] 言語カード遷移先URL生成:
//   PHP側の __AC_NAV_LOCAL（file_exists結果）を参照し、
//   現在のドメイン配下にパスが存在すれば相対パスで遷移、
//   無ければ https://audiocafe.tokyo/... のフルURLで遷移する。
//   どのドメインからアクセスしても「そのドメイン内に /aruaru/ があれば優先」。
function __acNavUrl(localKey, path, gc, withLang){
  // __AC_NAV_LOCAL がPHPから注入されていない場合でも ReferenceError を出さない。
  // 未定義時は安全側に倒して audiocafe.tokyo のフルURLにフォールバックする。
  var navLocal = (typeof __AC_NAV_LOCAL !== 'undefined') ? __AC_NAV_LOCAL : null;
  var base = (navLocal && navLocal[localKey])
    ? path                          // 同ドメイン配下に存在 → 相対パス
    : 'https://audiocafe.tokyo' + path; // 存在しない → audiocafe.tokyo フルURL
  if (!withLang) return base;
  if (gc === 'ja') return base + '?lang=ja';
  return base + '?lang=' + encodeURIComponent(gc) + '#translateto=' + encodeURIComponent(gc);
}
function makeAcNavAruaruUrl(gc){
  return __acNavUrl('aruaru', '/aruaru/', gc, true);
}
function makeAcNavAruaruLadyUrl(gc){
  return __acNavUrl('aruaruLady', '/aruaru-lady/', gc, true);
}
function makeAcNavRakutenMobileUrl(gc){
  if (gc === 'ja') return __acNavUrl('rakutenMobile', '/rakuten-mobile/', gc, false);
  return __acNavUrl('rakutenMobile', '/rakuten-mobile/', gc, true);
}
function makeAcNavGoogleTransUrl(gc, pageUrl){
  // 日本語選択時: 左=pageUrl, 右=英語, UIは日本語
  var tl = (gc === 'ja') ? 'en' : gc;
  var hl = (gc === 'ja') ? 'ja' : gc;
  var tldMap = {'zh-CN':'com.cn','zh-TW':'com.tw','ru':'ru','de':'de','fr':'fr','it':'it','es':'es','pt':'com.br','ko':'co.kr','ja':'co.jp'};
  var tld = tldMap[hl] || (hl === 'ja' ? 'co.jp' : 'com');
  return 'https://translate.google.' + tld + '/?hl=' + encodeURIComponent(hl) +
         '&sl=ja&tl=' + encodeURIComponent(tl) +
         '&text=' + encodeURIComponent(pageUrl) + '&op=translate';
}

/** Google翻訳サイトピッカー i18n (タイトル + 元の画面に戻る) */
var AC_NAV_MODAL_I18N = {
  "ja": { title: "Google翻訳サイトを表示しますか？", cancel: "元の画面に戻る", hint: "選んだ言語で開きます。日本語の場合は翻訳なしで開きます。", mixlist: "📋 言語カード＆/top 要約LIST", googleTrans: "🌐 Google翻訳サイトへ移動" },
  "en": { title: "Display the Google Translate site?", cancel: "Back to previous screen", hint: "Opens in your selected language. Japanese opens without translation.", mixlist: "📋 Language Card & /top Summary LIST", googleTrans: "🌐 Go to Google Translate Site" },
  "zh-CN": { title: "要显示 Google 翻译网站吗？", cancel: "返回上一页", hint: "将以您选择的语言打开。日语不会被翻译。", mixlist: "📋 语言卡片 & /top 摘要LIST", googleTrans: "🌐 前往 Google 翻译网站" },
  "zh-TW": { title: "要顯示 Google 翻譯網站嗎？", cancel: "返回上一頁", hint: "將以您選擇的語言開啟。日語不會被翻譯。", mixlist: "📋 語言卡片 & /top 摘要LIST", googleTrans: "🌐 前往 Google 翻譯網站" },
  "ko": { title: "Google 번역 사이트를 표시할까요?", cancel: "이전 화면으로 돌아가기", hint: "선택한 언어로 열립니다. 일본어는 번역 없이 열립니다.", mixlist: "📋 언어 카드 & /top 요약 LIST", googleTrans: "🌐 Google 번역 사이트로 이동" },
  "fr": { title: "Afficher le site Google Traduction ?", cancel: "Retour à l'écran précédent", hint: "S'ouvre dans la langue sélectionnée. Le japonais s'ouvre sans traduction.", mixlist: "📋 Carte de langue & Résumé /top LIST", googleTrans: "🌐 Aller sur Google Traduction" },
  "de": { title: "Google Übersetzer-Website anzeigen?", cancel: "Zurück zum vorherigen Bildschirm", hint: "Öffnet in der gewählten Sprache. Japanisch öffnet ohne Übersetzung.", mixlist: "📋 Sprachkarte & /top Zusammenfassung LIST", googleTrans: "🌐 Zur Google Übersetzer-Website" },
  "es": { title: "¿Mostrar el sitio de Google Traductor?", cancel: "Volver a la pantalla anterior", hint: "Se abre en el idioma seleccionado. El japonés se abre sin traducción.", mixlist: "📋 Tarjeta de idioma & Resumen /top LIST", googleTrans: "🌐 Ir al sitio de Google Traductor" },
  "pt": { title: "Exibir o site do Google Tradutor?", cancel: "Voltar à tela anterior", hint: "Abre no idioma selecionado. O japonês abre sem tradução.", mixlist: "📋 Cartão de idioma & Resumo /top LIST", googleTrans: "🌐 Ir para o site do Google Tradutor" },
  "it": { title: "Visualizzare il sito di Google Traduttore?", cancel: "Torna alla schermata precedente", hint: "Si apre nella lingua selezionata. Il giapponese si apre senza traduzione.", mixlist: "📋 Scheda lingua & Riepilogo /top LIST", googleTrans: "🌐 Vai al sito di Google Traduttore" },
  "ru": { title: "Открыть сайт Google Переводчика?", cancel: "Вернуться к предыдущему экрану", hint: "Открывается на выбранном языке. Японский открывается без перевода.", mixlist: "📋 Языковая карточка & Сводка /top LIST", googleTrans: "🌐 Перейти на сайт Google Переводчика" },
  "ar": { title: "هل تريد عرض موقع ترجمة Google؟", cancel: "العودة إلى الشاشة السابقة", hint: "يفتح باللغة المختارة. يفتح اليابانية بدون ترجمة.", mixlist: "📋 بطاقة اللغة & قائمة ملخص /top", googleTrans: "🌐 الانتقال إلى موقع ترجمة Google" },
  "hi": { title: "Google अनुवाद साइट दिखाएं?", cancel: "पिछली स्क्रीन पर वापस जाएं", hint: "चुनी गई भाषा में खुलता है। जापानी बिना अनुवाद के खुलता है।", mixlist: "📋 भाषा कार्ड & /top सारांश LIST", googleTrans: "🌐 Google अनुवाद साइट पर जाएं" },
  "th": { title: "แสดงเว็บไซต์ Google แปลภาษา?", cancel: "กลับไปยังหน้าจอก่อนหน้า", hint: "เปิดในภาษาที่เลือก ภาษาญี่ปุ่นจะเปิดโดยไม่มีการแปล", mixlist: "📋 บัตรภาษา & สรุป /top LIST", googleTrans: "🌐 ไปที่เว็บไซต์ Google แปลภาษา" },
  "vi": { title: "Hiển thị trang Google Dịch?", cancel: "Quay lại màn hình trước", hint: "Mở bằng ngôn ngữ đã chọn. Tiếng Nhật mở mà không dịch.", mixlist: "📋 Thẻ ngôn ngữ & Tóm tắt /top LIST", googleTrans: "🌐 Đến trang Google Dịch" },
  "id": { title: "Tampilkan situs Google Terjemahan?", cancel: "Kembali ke layar sebelumnya", hint: "Dibuka dalam bahasa yang dipilih. Bahasa Jepang dibuka tanpa terjemahan.", mixlist: "📋 Kartu bahasa & Ringkasan /top LIST", googleTrans: "🌐 Ke situs Google Terjemahan" },
  "uk": { title: "Відкрити сайт Google Перекладача?", cancel: "Повернутися до попереднього екрана", hint: "Відкривається обраною мовою. Японська відкривається без перекладу.", mixlist: "📋 Мовна картка & Зведення /top LIST", googleTrans: "🌐 Перейти на сайт Google Перекладача" },
  "tr": { title: "Google Çeviri sitesi açılsın mı?", cancel: "Önceki ekrana dön", hint: "Seçili dilde açılır. Japonca çeviri olmadan açılır.", mixlist: "📋 Dil Kartı & /top Özeti LIST", googleTrans: "🌐 Google Çeviri Sitesine Git" },
  "nl": { title: "Google Translate-site weergeven?", cancel: "Terug naar vorig scherm", hint: "Wordt geopend in de geselecteerde taal. Japans opent zonder vertaling.", mixlist: "📋 Taalkaart & /top Samenvatting LIST", googleTrans: "🌐 Naar Google Translate-site" },
  "pl": { title: "Wyświetlić stronę Tłumacza Google?", cancel: "Wróć do poprzedniego ekranu", hint: "Otwiera się w wybranym języku. Japoński otwiera się bez tłumaczenia.", mixlist: "📋 Karta językowa & Podsumowanie /top LIST", googleTrans: "🌐 Przejdź do Tłumacza Google" },
  "fa": { title: "آیا می‌خواهید سایت Google Translate را نمایش دهید؟", cancel: "بازگشت به صفحه قبلی", hint: "در زبان انتخابی باز می‌شود. ژاپنی بدون ترجمه باز می‌شود.", mixlist: "📋 کارت زبان & خلاصه /top LIST", googleTrans: "🌐 رفتن به سایت ترجمه Google" },
  "he": { title: "להציג את אתר Google Translate?", cancel: "חזרה למסך הקודם", hint: "נפתח בשפה שנבחרה. יפנית נפתחת ללא תרגום.", mixlist: "📋 כרטיס שפה & סיכום /top LIST", googleTrans: "🌐 עבור לאתר Google Translate" },
  "el": { title: "Εμφάνιση ιστότοπου Google Μεταφραστή;", cancel: "Επιστροφή στην προηγούμενη οθόνη", hint: "Ανοίγει στην επιλεγμένη γλώσσα. Τα Ιαπωνικά ανοίγουν χωρίς μετάφραση.", mixlist: "📋 Κάρτα γλώσσας & Σύνοψη /top LIST", googleTrans: "🌐 Μετάβαση στον ιστότοπο Google Μεταφραστή" },
  "sv": { title: "Visa Google Translate-sidan?", cancel: "Tillbaka till föregående skärm", hint: "Öppnas på valt språk. Japanska öppnas utan översättning.", mixlist: "📋 Språkkort & /top Sammanfattning LIST", googleTrans: "🌐 Gå till Google Translate" },
  "da": { title: "Vis Google Oversæt-siden?", cancel: "Tilbage til forrige skærm", hint: "Åbner på det valgte sprog. Japansk åbner uden oversættelse.", mixlist: "📋 Sprogkort & /top Resumé LIST", googleTrans: "🌐 Gå til Google Oversæt" },
  "fi": { title: "Näytetäänkö Google Kääntäjä -sivu?", cancel: "Takaisin edelliseen näyttöön", hint: "Avautuu valitulla kielellä. Japani avautuu ilman käännöstä.", mixlist: "📋 Kielikortti & /top Yhteenveto LIST", googleTrans: "🌐 Siirry Google Kääntäjään" },
  "cs": { title: "Zobrazit stránku Google Translate?", cancel: "Zpět na předchozí obrazovku", hint: "Otevře se ve vybraném jazyce. Japonština se otevře bez překladu.", mixlist: "📋 Jazyková karta & Shrnutí /top LIST", googleTrans: "🌐 Přejít na Google Translate" },
  "ro": { title: "Afișați site-ul Google Translate?", cancel: "Înapoi la ecranul anterior", hint: "Se deschide în limba selectată. Japoneza se deschide fără traducere.", mixlist: "📋 Card limbă & Rezumat /top LIST", googleTrans: "🌐 Mergeți la Google Translate" },
  "hu": { title: "Megjelenítse a Google Fordító webhelyet?", cancel: "Vissza az előző képernyőre", hint: "A kiválasztott nyelven nyílik meg. A japán fordítás nélkül nyílik meg.", mixlist: "📋 Nyelvkártya & /top Összefoglaló LIST", googleTrans: "🌐 Ugrás a Google Fordítóhoz" },
  "sw": { title: "Onyesha tovuti ya Google Translate?", cancel: "Rudi kwenye skrini iliyopita", hint: "Inafunguliwa katika lugha iliyochaguliwa. Kijapani inafunguliwa bila tafsiri.", mixlist: "📋 Kadi ya lugha & Muhtasari /top LIST", googleTrans: "🌐 Nenda kwenye Google Translate" }
};

function getAcNavModalDict(lang) {
  var k = lang || "ja";
  var prefix = k.split("-")[0];
  return AC_NAV_MODAL_I18N[k] || AC_NAV_MODAL_I18N[prefix] || AC_NAV_MODAL_I18N["ja"];
}



function trimCardUrlTail(s){
  if(!s||typeof s!=="string") return "";
  return s.replace(/[\s).,;>'"\]]+$/,"");
}

function extractHttpUrlsFromString(str){
  if(!str||typeof str!=="string") return [];
  var re=/https?:\/\/[^\s<>"'`\]]+/gi;
  var out=[], m;
  while((m=re.exec(str))!==null){
    var u=trimCardUrlTail(m[0]);
    if(u) out.push(u);
  }
  return out;
}

function isTranslateInfrastructureUrl(urlStr){
  try{
    var h=new URL(urlStr,window.location.href).hostname.toLowerCase();
    if(h==="translate.google.com") return true;
    if(h==="translate.goog"||h.slice(-15)===".translate.goog") return true;
    return false;
  }catch(e){ return true; }
}

function isTopDestinationUrl(urlStr){
  try{
    var u=new URL(urlStr,window.location.href);
    var cur=(window.location.hostname||"").toLowerCase();
    var host=(u.hostname||"").toLowerCase();
    var path=(u.pathname||"").replace(/\/+$/,"")||"/";
    if(host===cur||host===""){
      if(path==="/top"||path.indexOf("/top/")===0) return true;
    }
    return false;
  }catch(e){ return false; }
}

function shortLinkLabel(href){
  try{
    var u=new URL(href);
    var t=u.host+u.pathname+(u.search?"?…":"");
    if(t.length>56) t=t.slice(0,53)+"\u2026";
    return t;
  }catch(e){ return href; }
}

function mergeCardOutboundLinks(c){
  var map={};
  function set(href, lab){
    if(!href||typeof href!=="string") return;
    href=trimCardUrlTail(href.trim());
    if(!/^https?:\/\//i.test(href)) return;
    if(isTranslateInfrastructureUrl(href)) return;
    if(isTopDestinationUrl(href)) return;
    var Lb=(lab&&String(lab).trim())?String(lab).trim():"";
    if(!map[href]) map[href]={href:href,label:Lb||shortLinkLabel(href)};
    else if(Lb) map[href].label=Lb;
  }
  var j;
  if(c.cardLinks&&c.cardLinks.length){
    for(j=0;j<c.cardLinks.length;j++){
      var lk=c.cardLinks[j];
      if(lk&&lk.href) set(lk.href, lk.label||"");
    }
  }
  var parts=[];
  if(typeof c.c==="string") parts=parts.concat(extractHttpUrlsFromString(c.c));
  if(typeof c.d==="string") parts=parts.concat(extractHttpUrlsFromString(c.d));
  for(j=0;j<parts.length;j++) set(parts[j], "");
  var out=[], k;
  for(k in map){
    if(Object.prototype.hasOwnProperty.call(map,k)) out.push(map[k]);
  }
  return out;
}

var searchEl=document.getElementById("search");
var pillsEl=document.getElementById("pills");
var mainEl=document.getElementById("main");
var activeRegion="all";

function buildPills(){
  var h='<button class="pill'+(activeRegion==="all"?' active':'')+'" data-r="all">All</button>';
  h+='<button class="pill'+(activeRegion===ABC_KEY?' active':'')+'" data-r="'+ABC_KEY+'">'+ABC_LABEL+'</button>';
  for(var i=0;i<REGIONS.length;i++){
    var isActive=(REGIONS[i]===activeRegion);
    h+='<button class="pill'+(isActive?' active':'')+'" data-r="'+REGIONS[i]+'">'+REGION_LABELS[REGIONS[i]]+'</button>';
  }
  pillsEl.innerHTML=h;
  var btns=pillsEl.querySelectorAll(".pill");
  for(var j=0;j<btns.length;j++){
    (function(b){
      b.addEventListener("click",function(){
        activeRegion=b.getAttribute("data-r");
        var all=pillsEl.querySelectorAll(".pill");
        for(var k=0;k<all.length;k++) all[k].className="pill";
        b.className="pill active";
        render();
      });
    })(btns[j]);
  }
}

function render(){
  var q=(searchEl.value||"").toLowerCase().trim();
  var base=L;
  if(activeRegion!=="all"&&activeRegion!==ABC_KEY){
    base=[];
    for(var i=0;i<L.length;i++){if(L[i].r===activeRegion)base.push(L[i]);}
  }
  var items=[];
  for(var i=0;i<base.length;i++){
    var c=base[i];
    if(!q||c.n.toLowerCase().indexOf(q)!==-1||c.t.toLowerCase().indexOf(q)!==-1||c.g.toLowerCase().indexOf(q)!==-1||c.c.toLowerCase().indexOf(q)!==-1||c.a.toLowerCase().indexOf(q)!==-1){
      items.push(c);
    }
  }
  if(!items.length){mainEl.innerHTML='<p class="empty">No languages found.</p>';return;}

  var html="";

  if(activeRegion===ABC_KEY){
    var sorted=items.slice().sort(function(a,b){
      var x=a.n.toLowerCase(),y=b.n.toLowerCase();
      return x<y?-1:x>y?1:0;
    });
    var groups={},letters=[];
    for(var i=0;i<sorted.length;i++){
      var letter=sorted[i].n.charAt(0).toUpperCase();
      if(!groups[letter]){groups[letter]=[];letters.push(letter);}
      groups[letter].push(sorted[i]);
    }
    letters.sort();
    for(var i=0;i<letters.length;i++){
      var arr=groups[letters[i]];
      html+='<section class="region-section"><h2 class="region-title">'+esc(letters[i])+'<span class="region-count">('+arr.length+')</span></h2><div class="grid">';
      for(var j=0;j<arr.length;j++) html+=cardHtml(arr[j]);
      html+='</div></section>';
    }
  }else if(activeRegion==="all"){
    /* All: L配列のカスタム順序をそのまま維持してフラット表示 */
    html+='<section class="region-section"><div class="grid">';
    for(var i=0;i<items.length;i++) html+=cardHtml(items[i]);
    html+='</div></section>';
  }else{
    var grouped={};
    grouped[activeRegion]=[];
    for(var i=0;i<items.length;i++){
      if(items[i].r===activeRegion) grouped[activeRegion].push(items[i]);
    }
    var arr=grouped[activeRegion];
    if(arr&&arr.length){
      html+='<section class="region-section"><h2 class="region-title">'+REGION_LABELS[activeRegion]+'<span class="region-count">('+arr.length+')</span></h2><div class="grid">';
      for(var j=0;j<arr.length;j++) html+=cardHtml(arr[j]);
      html+='</div></section>';
    }
  }
  mainEl.innerHTML=html;
}

// ===== エジプトカード マスター自動コピー =====
// エジプトカード（a:"EGYPT"）の c・d・cardLinks（エジプトとインカの地下でUFOと
// 日本語の石板が見つかった内容＋UFO原理解明のYouTube紹介）を参照する。
// ★[仕様変更] この内容は「エジプトカード」と「日本語カード(JAPAN)」だけに表示する。
//   エジプトカードは元から保持、日本語カードには末尾へマージ、その他の言語カードには
//   一切追記しない（同じ文章を全削除）。
var _egyptMaster = (function(){
  for(var _i=0;_i<L.length;_i++){
    if(L[_i].a==='EGYPT') return L[_i];
  }
  return null;
})();

function cardHtml(c){
  // DPRに応じて国旗の解像度を自動選択（最大w640 = 4K/8K対応）
  var dpr = window.devicePixelRatio || 1;
  var flagW = dpr >= 3 ? 'w640' : dpr >= 2 ? 'w320' : 'w160';
  var transHref = makeUrl(c.g);

  // ===== エジプトマスター自動マージ =====
  // ★[仕様変更] エジプトカードの内容（UFO・日本語の石板・UFO原理動画）は
  //   日本語カード(JAPAN)にのみ末尾追記する。エジプト自身は元から保持、
  //   その他の言語カードには一切追記しない。
  var cExt = c; // デフォルトはそのまま
  if(_egyptMaster && c.a === 'JAPAN'){
    var extraC = (_egyptMaster.c && c.c !== _egyptMaster.c)
      ? (c.c ? c.c + '\n\n' + _egyptMaster.c : _egyptMaster.c) : c.c;
    var extraD = (_egyptMaster.d && c.d !== _egyptMaster.d)
      ? (c.d ? c.d + '\n\n' + _egyptMaster.d : _egyptMaster.d) : c.d;
    // cardLinks: 既存 + エジプト分をマージ（重複href除去）
    var baseLinks = c.cardLinks || [];
    var egyptLinks = _egyptMaster.cardLinks || [];
    var mergedLinks = baseLinks.slice();
    var existHrefs = {};
    for(var _ei=0;_ei<baseLinks.length;_ei++){
      if(baseLinks[_ei]&&baseLinks[_ei].href) existHrefs[baseLinks[_ei].href]=1;
    }
    for(var _ej=0;_ej<egyptLinks.length;_ej++){
      var _elk = egyptLinks[_ej];
      if(_elk&&_elk.href&&!existHrefs[_elk.href]) mergedLinks.push(_elk);
    }
    cExt = {
      g:c.g, n:c.n, t:c.t, a:c.a, r:c.r,
      c:extraC, d:extraD,
      cardLinks:mergedLinks,
      bioScroll:c.bioScroll, fc:c.fc, p:c.p
    };
  }

  var merged = mergeCardOutboundLinks(cExt);
  var linksAttr = '';
  var linksHtml = '';
  if (merged.length) {
    linksAttr = ' data-ac-card-links="' + esc(JSON.stringify(merged)) + '"';
    for (var li = 0; li < merged.length; li++) {
      var lk = merged[li];
      var h = lk.href || '';
      var lab = lk.label || h;
      if (!h) continue;
      linksHtml += '<a class="card-exlink" href="' + esc(h) + '" target="_blank" rel="noopener noreferrer">' + esc(lab) + '</a>';
    }
  }
  var bioScrollClass = cExt.bioScroll ? ' card--bio-scroll' : '';
  // p フィールド: ネイティブ語名の後に追加表示するサブラベル（改行区切り）
  var pHtml = '';
  if (cExt.p) {
    var pLines = cExt.p.split('\n');
    for (var pi = 0; pi < pLines.length; pi++) {
      pHtml += '<span class="card-sublabel notranslate" translate="no">'+esc(pLines[pi])+'</span>';
    }
  }
  // n フィールド: bioScroll の場合は左右スクロール付き card-en-scroll で表示
  var nHtml = cExt.bioScroll
    ? '<span class="card-en card-en-scroll">'+esc(cExt.n)+'</span>'
    : '<span class="card-en">'+esc(cExt.n)+'</span>';
  return '<div class="card'+bioScrollClass+'" role="button" tabindex="0" data-lang-code="' + esc(cExt.g) + '" data-ac-translate-href="' + esc(transHref) + '"' + linksAttr + '>'
    +'<img class="card-flag" src="https://flagcdn.com/'+flagW+'/'+cExt.fc+'.png" alt="'+esc(cExt.c)+'" loading="lazy" decoding="async">'
    +'<span class="card-code notranslate" translate="no">'+esc(cExt.a)+'</span>'
    +'<span class="card-native notranslate" translate="no">'+esc(cExt.t).replace(/\n/g,'<br>')+'</span>'
    + pHtml
    + nHtml
    +'<span class="card-country">'+esc(cExt.c)+'</span>'
    +(cExt.d ? '<span class="card-country">'+esc(cExt.d)+'</span>' : '')
    + linksHtml
    +'</div>';
}

// 言語カード: div + 内部リンク。ルートでは googtrans を付けない。
(function(){
  var acNavPending = null;

  function clearGoogleTranslateCookie(){
    try{ document.cookie = 'googtrans=; path=/; max-age=0; SameSite=Lax'; }catch(e){}
    try{ document.cookie = 'googtrans=/ja/ja; path=/; max-age=0; SameSite=Lax'; }catch(e){}
    try{
      var parts = location.hostname.split('.');
      if(parts.length >= 2){
        var dom = '.' + parts.slice(-2).join('.');
        document.cookie = 'googtrans=; path=/; domain=' + dom + '; max-age=0; SameSite=Lax';
        document.cookie = 'googtrans=/ja/ja; path=/; domain=' + dom + '; max-age=0; SameSite=Lax';
      }
    }catch(e){}
  }

  function persistLangPreference(gc, setGoogtrans){
    try{ sessionStorage.setItem('selectedLang', gc); }catch(e){}
    try{ localStorage.setItem('selectedLang', gc); }catch(e){}
    if(!setGoogtrans) return;
    var v = '/ja/' + (gc === 'ja' ? 'ja' : gc);
    try{ document.cookie = 'googtrans=' + v + '; path=/; max-age=31536000; SameSite=Lax'; }catch(e){}
    try{
      var host = location.hostname;
      var parts = host.split('.');
      if(parts.length >= 2){
        document.cookie = 'googtrans=' + v + '; path=/; domain=.' + parts.slice(-2).join('.') + '; max-age=31536000; SameSite=Lax';
      }
    }catch(e){}
  }

  function readCardLinksFromEl(el){
    if(!el) return [];
    var raw = el.getAttribute('data-ac-card-links');
    if(!raw) return [];
    try{ return JSON.parse(raw); }catch(e){ return []; }
  }

  function clearAcNavExtraBtns(){
    var wrap = document.getElementById('acNavExtraBtns');
    if(wrap) wrap.innerHTML = '';
  }

  function renderAcNavExtras(links){
    var wrap = document.getElementById('acNavExtraBtns');
    if(!wrap) return;
    wrap.innerHTML = '';
    if(!links || !links.length) return;
    var cap = document.createElement('p');
    cap.className = 'ac-nav-modal__extra-caption';
    cap.textContent = 'この言語カードの追加リンク（googtrans なし・新しいタブ）';
    wrap.appendChild(cap);
    for(var i=0;i<links.length;i++){
      (function(entry){
        var href = entry.href || '';
        if(!href) return;
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'ac-nav-modal__btn';
        btn.textContent = entry.label || href;
        btn.addEventListener('click', function(){
          var pend = acNavPending;
          if(!pend) return;
          var gc = pend.gc;
          clearGoogleTranslateCookie();
          persistLangPreference(gc, false);
          closeAcNavModal();
          window.open(href, '_blank', 'noopener,noreferrer');
        });
        wrap.appendChild(btn);
      })(links[i]);
    }
  }

  function closeAcNavModal(){
    var m = document.getElementById('acNavChoiceModal');
    if(m){ m.classList.remove('is-open'); m.setAttribute('hidden',''); }
    clearAcNavExtraBtns();
    acNavPending = null;
  }

  function openAcNavModal(gc, cardLinks){
    var pageUrl = location.href.split('#')[0].split('?')[0]; // Google翻訳サイト用：現在のクリーンURL
    var dest = {
      ac:          makeAcNavAudiocafeRoot(gc),
      acTop:       makeAcNavRaysoftTop(gc),
      aruaru:      makeAcNavAruaruUrl(gc),
      aruaruLady:  makeAcNavAruaruLadyUrl(gc),
      rakutenMobile: makeAcNavRakutenMobileUrl(gc),
      googleTrans: makeAcNavGoogleTransUrl(gc, pageUrl),
      mixlist:     "https://audiocafe.tokyo/?lang=" + encodeURIComponent((gc && (""+gc).trim()) ? gc : "ja") + "&mixlist=1"
    };
    dest.ac = guardAcNavRootHref(dest.ac, gc);
    acNavPending = { gc: gc, dest: dest, cardLinks: cardLinks || [] };
    var m = document.getElementById('acNavChoiceModal');
    function syncAcNavBtnHrefs(d){
      var pairs = [
        ['acNavBtnAc', 'ac'],
        ['acNavBtnAcTop', 'acTop'],
        ['acNavBtnAruaru', 'aruaru'],
        ['acNavBtnAruaruLady', 'aruaruLady'],
        ['acNavBtnRakutenMobile', 'rakutenMobile'],
        ['acNavBtnMixlist', 'mixlist']
      ];
      for(var pi=0;pi<pairs.length;pi++){
        var el = document.getElementById(pairs[pi][0]);
        var k = pairs[pi][1];
        if(!el || !d[k]) continue;
        el.setAttribute('data-ac-nav-dest', k);
        el.setAttribute('data-ac-nav-href', d[k]);
      }
    }
    syncAcNavBtnHrefs(dest);
    if(!m){
      clearGoogleTranslateCookie();
      persistLangPreference(gc, false);
      location.assign(dest.ac);
      return;
    }
    // 選択された言語に応じてタイトル・キャンセル文言を切り替え
    try {
      var dict = getAcNavModalDict(gc);
      var titleEl = document.getElementById('acNavChoiceTitle');
      var cancelEl = document.getElementById('acNavBtnCancel');
      var hintEl = m.querySelector('.ac-nav-modal__hint');
      var mixlistEl = document.getElementById('acNavBtnMixlist');
      var googleTransEl = document.getElementById('acNavBtnGoogleTrans');
      if (titleEl) titleEl.textContent = dict.title;
      if (cancelEl) cancelEl.textContent = dict.cancel;
      if (hintEl) hintEl.textContent = dict.hint;
      if (mixlistEl && dict.mixlist) mixlistEl.textContent = dict.mixlist;
      if (googleTransEl && dict.googleTrans) googleTransEl.textContent = dict.googleTrans;
    } catch(e) {}
    m.classList.add('is-open');
    m.removeAttribute('hidden');
    renderAcNavExtras(acNavPending.cardLinks);
    var b = document.getElementById('acNavBtnAc');
    if(b) b.focus();
  }

  function openLanguageCard(card, ev){
    if(ev.ctrlKey || ev.metaKey || ev.shiftKey || ev.altKey) return false;
    var gc = card.getAttribute('data-lang-code');
    if(!gc) return false;
    openAcNavModal(gc, readCardLinksFromEl(card));
    return true;
  }

  function onClick(ev){
    if(ev.button !== 0) return;
    var ex = ev.target.closest && ev.target.closest('a.card-exlink');
    if(ex){
      var card0 = ex.closest('.card[data-lang-code]');
      if(card0){
        clearGoogleTranslateCookie();
        persistLangPreference(card0.getAttribute('data-lang-code'), false);
      }
      return;
    }
    // ★本文(.card-country: c.c / c.d)のクリック/タップは画面遷移させない。
    //   テキスト選択・コピーを優先する（遷移するのは a.card-exlink リンクのみ）。
    if(ev.target.closest && ev.target.closest('.card-country')) return;
    var card = ev.target.closest && ev.target.closest('.card[data-lang-code]');
    if(!card) return;
    if(openLanguageCard(card, ev)){
      ev.preventDefault();
      ev.stopPropagation();
    }
  }

  function onAuxClick(ev){
    if(ev.button !== 1) return;
    if(ev.target.closest && ev.target.closest('a.card-exlink')) return;
    if(ev.target.closest && ev.target.closest('.card-country')) return;
    var card = ev.target.closest && ev.target.closest('.card[data-lang-code]');
    if(!card) return;
    var translateHref = card.getAttribute('data-ac-translate-href');
    if(!translateHref) return;
    ev.preventDefault();
    clearGoogleTranslateCookie();
    persistLangPreference(card.getAttribute('data-lang-code'), false);
    window.open(translateHref, '_blank', 'noopener,noreferrer');
  }

  function onCardKeydown(ev){
    if(ev.key !== 'Enter' && ev.key !== ' ') return;
    var card = ev.target.closest && ev.target.closest('.card[data-lang-code]');
    if(!card || !mainEl || !mainEl.contains(card)) return;
    if(ev.target.closest && ev.target.closest('a.card-exlink')) return;
    if(openLanguageCard(card, ev)){
      ev.preventDefault();
      ev.stopPropagation();
    }
  }

  if(mainEl) mainEl.addEventListener('click', onClick, true);
  if(mainEl) mainEl.addEventListener('auxclick', onAuxClick, true);
  if(mainEl) mainEl.addEventListener('keydown', onCardKeydown, true);

  function wireAcNavModal(){
    var m = document.getElementById('acNavChoiceModal');
    if(!m) return;
    m.addEventListener('click', function(ev){
      if(ev.target.getAttribute && ev.target.getAttribute('data-ac-nav-dismiss') === '1') closeAcNavModal();
    });
    var modalBox = m.querySelector('.ac-nav-modal__box');
    if(modalBox){
      modalBox.addEventListener('click', function(ev){ ev.stopPropagation(); });
    }
    var btnAc    = document.getElementById('acNavBtnAc');
    var btnAcTop = document.getElementById('acNavBtnAcTop');
    var btnAru   = document.getElementById('acNavBtnAruaru');
    var btnLady  = document.getElementById('acNavBtnAruaruLady');
    var btnGt    = document.getElementById('acNavBtnGoogleTrans');
    var btnCx    = document.getElementById('acNavBtnCancel');
    function goDestHref(href, gc, destKey){
      if(!href) return;
      clearGoogleTranslateCookie();
      persistLangPreference(gc, false);
      closeAcNavModal();
      if(gc === 'ja'){
        // #translateto= のみ除去。?lang=ja は残して遷移先でキャッシュクリアさせる
        try{
          var u = new URL(href, location.href);
          var h = u.hash || '';
          if(h){ h = h.replace(/[#&]?translateto=[^&]*/g,'').replace(/^#?&/,'#').replace(/^#$/,''); u.hash = h; }
          href = u.toString().replace(/#$/,'');
        }catch(e){}
        // sessionStorageにforce_jaフラグをセット（遷移先で参照）
        try{ sessionStorage.setItem('__ac_force_ja','1'); }catch(e){}
        try{ sessionStorage.setItem('selectedLang','ja'); }catch(e){}
        try{ localStorage.setItem('selectedLang','ja'); }catch(e){}
        // 現在のドメインのgoogtransを全パスで完全削除
        try{
          var _domains = [location.hostname, '.'+location.hostname];
          var _hp = location.hostname.split('.');
          if(_hp.length >= 2) _domains.push('.'+_hp.slice(-2).join('.'));
          var _paths = ['/','/top','/top/','/aruaru','/aruaru/','/aruaru-lady','/aruaru-lady/','/rakuten-mobile','/rakuten-mobile/'];
          var _exp = 'expires=Thu, 01 Jan 1970 00:00:00 GMT';
          _domains.forEach(function(d){
            _paths.forEach(function(p){
              document.cookie='googtrans=; path='+p+'; domain='+d+'; max-age=0; '+_exp+'; SameSite=Lax';
            });
          });
          _paths.forEach(function(p){
            document.cookie='googtrans=; path='+p+'; max-age=0; '+_exp+'; SameSite=Lax';
          });
        }catch(e){}
      }
      try{
        var uNav = new URL(href, location.href);
        var pNav = uNav.pathname.replace(/\/+$/,"") || "/";
        // BUG修正: mixlist遷移時に lang が抜けていたら gc から復元する
        if(uNav.searchParams.get("mixlist") && !uNav.searchParams.get("lang")){
          var fixGc = (gc && (""+gc).trim()) ? (""+gc).trim() : 'ja';
          uNav.searchParams.set('lang', fixGc);
          href = uNav.toString();
        }
        if((pNav === "/" || pNav === "/index.php" || pNav === "/rakuten-mobile" || pNav === "/rakuten-mobile/index.php") && uNav.searchParams.get("lang")){
          uNav.searchParams.set('_ac_nav', String(Date.now()));
          href = uNav.toString();
        }
      }catch(e){}
      location.assign(href);
    }
    function goDest(key){
      if(!acNavPending) return;
      var gc = acNavPending.gc;
      var href;
      // BUG修正: mixlist は dest の古い値ではなく gc から再生成
      if(key === 'mixlist'){
        var sg = (gc && (""+gc).trim()) ? (""+gc).trim() : 'ja';
        href = 'https://audiocafe.tokyo/?lang=' + encodeURIComponent(sg) + '&mixlist=1';
      } else {
        href = acNavPending.dest[key];
      }
      goDestHref(href, gc, key);
    }
    function resolveAcNavHref(el, key, gc, destObj){
      // BUG修正: mixlist は古い属性値を一切信用せず、gc から必ず再生成する。
      // gc が空・null・undefined の場合は 'ja' をデフォルトにし、lang抜けを完全防止。
      var safeGc = (gc && (""+gc).trim()) ? (""+gc).trim() : 'ja';
      if(key === 'mixlist'){
        return 'https://audiocafe.tokyo/?lang=' + encodeURIComponent(safeGc) + '&mixlist=1';
      }
      var href = (el && el.getAttribute('data-ac-nav-href')) || (destObj && destObj[key]) || '';
      if(!href && gc){
        if(key === 'ac') href = makeAcNavAudiocafeRoot(gc);
        else if(key === 'acTop') href = makeAcNavRaysoftTop(gc);
        else if(key === 'aruaru') href = makeAcNavAruaruUrl(gc);
        else if(key === 'aruaruLady') href = makeAcNavAruaruLadyUrl(gc);
        else if(key === 'rakutenMobile') href = makeAcNavRakutenMobileUrl(gc);
      }
      if(key === 'ac') href = guardAcNavRootHref(href, gc);
      return href;
    }
    function navBtnDestKey(el, fallbackKey){
      if(el && el.id === 'acNavBtnAc') return 'ac';
      if(el && el.id === 'acNavBtnAcTop') return 'acTop';
      if(el && el.id === 'acNavBtnAruaru') return 'aruaru';
      if(el && el.id === 'acNavBtnAruaruLady') return 'aruaruLady';
      if(el && el.id === 'acNavBtnRakutenMobile') return 'rakutenMobile';
      if(el && el.id === 'acNavBtnMixlist') return 'mixlist';
      return (el && el.getAttribute('data-ac-nav-dest')) || fallbackKey;
    }
    function bindNavBtn(el, key){
      if(!el) return;
      el.addEventListener('click', function(ev){
        ev.preventDefault();
        ev.stopPropagation();
        var pend = acNavPending;
        if(!pend) return;
        var destKey = navBtnDestKey(el, key);
        var href = resolveAcNavHref(el, destKey, pend.gc, pend.dest);
        goDestHref(href, pend.gc, destKey);
      });
    }
    bindNavBtn(btnAc, 'ac');
    bindNavBtn(btnAcTop, 'acTop');
    bindNavBtn(btnAru, 'aruaru');
    // aruaru-lady: 直接 /aruaru-lady?lang=XX#translateto=XX へ遷移
    // (旧3択サブモーダルは廃止。/aruaru-lady 内の翻訳ウィジェットで切替する)
    bindNavBtn(btnLady, 'aruaruLady');
    bindNavBtn(document.getElementById('acNavBtnRakutenMobile'), 'rakutenMobile');
    bindNavBtn(document.getElementById('acNavBtnMixlist'), 'mixlist');
    if(btnGt)    btnGt.addEventListener('click',    function(){
      if(!acNavPending) return;
      var href = acNavPending.dest['googleTrans'];
      closeAcNavModal();
      window.open(href, '_blank', 'noopener,noreferrer');
    });
    if(btnCx) btnCx.addEventListener('click', closeAcNavModal);
    document.addEventListener('keydown', function(ev){
      if(ev.key !== 'Escape') return;
      if(!m.classList.contains('is-open')) return;
      closeAcNavModal();
    });
  }
  wireAcNavModal();

})();

function esc(s){var d=document.createElement("div");d.textContent=s;return d.innerHTML;}

searchEl.addEventListener("input",function(){render();});
buildPills();
render();

/* Google Translate URL repair (images + links)
   - Fixes translate.goog proxy URLs and translate.google.com/website?u= wrapper URLs
   - Ensures flag images and external media still load even after translation */
(function(){
  // Only repair image URLs (flags) so we don't break translated navigation.
  function restoreUrl(url){
    if(!url||typeof url!=="string") return url;
    try{
      var u=new URL(url, window.location.href);
      var host=u.hostname;

      // translate.google.com wrapper
      if(host==="translate.google.com" && (u.pathname==="/website" || u.pathname==="/translate")){
        var wrapped=u.searchParams.get("u");
        if(!wrapped) return url;
        var prev=wrapped;
        for(var di=0;di<3;di++){
          try{
            var dec=decodeURIComponent(prev);
            if(dec===prev) break;
            prev=dec;
          }catch(e){break;}
        }
        return prev;
      }

      // translate.goog proxy
      if(host.indexOf(".translate.goog")!==-1){
        var originalDomain=host.replace(".translate.goog","").replace(/-/g,".");
        var params=u.searchParams;
        params.delete("_x_tr_sl");params.delete("_x_tr_tl");params.delete("_x_tr_hl");
        params.delete("_x_tr_pto");params.delete("_x_tr_hist");
        var search=params.toString();
        return "https://"+originalDomain+u.pathname+(search?"?"+search:"")+u.hash;
      }
      return url;
    }catch(e){
      return url;
    }
  }

  function fixAll(){
    var imgs=document.querySelectorAll("img[src]");
    for(var i=0;i<imgs.length;i++){
      var src=imgs[i].getAttribute("src");
      // Only touch flagcdn images; leave all other images untouched.
      if(!src) continue;
      if(src.indexOf("flagcdn.com")===-1) continue;
      var fixed=restoreUrl(src);
      if(fixed!==src) imgs[i].setAttribute("src",fixed);
    }
  }

  if(document.readyState==="loading"){
    document.addEventListener("DOMContentLoaded",fixAll);
  }else{
    fixAll();
  }
  window.addEventListener("load",function(){fixAll(); setTimeout(fixAll,1000); setTimeout(fixAll,3000);});
  try{
    var mo=new MutationObserver(function(){fixAll();});
    mo.observe(document.body||document.documentElement,{childList:true,subtree:true,attributes:true,attributeFilter:["href","src"]});
  }catch(e){}
})();
})();
</script>

<script src="https://www.youtube.com/iframe_api"></script>
<script>
(function(){
"use strict";
// =====================================================================
// ★ YouTubeシリーズの設定
//    btn    : シリーズボタンのテキスト
//    label  : 右下パネルに表示されるシリーズ名
//    urls   : 関連URLを上から列挙（ブログ・HP・YouTube・Facebook・Googleドライブ等）
//             → 各URLをフェッチしてページ内を調べ
//               YouTube > Facebook > Googleドライブ の優先順位で自動選択・再生
//             ※ YouTubeやyoutu.beのURLを直接書いた場合はフェッチ不要で即再生
// =====================================================================

var SEARCH_SERIES = [
{
    btn: 'KRS Rey Audio WARP-5',
    label: 'KRS Rey Audio WARP-5',
    urls: [
      'https://youtu.be/6EUEtclPZ-k?si=BHWPzAk9Jh60mIyA'
    ]
  },
   {
    btn: 'JBL Summit EVEREST 2026',
    label: 'JBL Summit EVEREST 2026',
    urls: [
      'https://www.youtube.com/watch?v=iz3jKEw_PoY',
      'https://www.youtube.com/watch?v=dgaWyWG0MGA'
    ]
  },
  {
    btn: 'JBL Summit K2',
    label: 'JBL Summit K2',
    urls: [
      'https://www.youtube.com/shorts/5GXnCuzYMMs'
    ]
  },
  {
    btn: 'JBL DD67000',
    label: 'JBL DD67000',
    urls: [
      'https://www.youtube.com/results?search_query=DD67000'
    ]
  },

  {
    btn: 'QUAD JBL',
    label: 'QUAD JBL',
    urls: [
      'https://youtu.be/asjUC5y1bdg?si=noL5h_fNud9dJlv0'
    ]
  },
  {
    btn: 'QUAD JBL4351 CUSTOM',
    label: 'QUAD 4351',
    urls: [
      'https://www.youtube.com/shorts/0fMzUOTsxJs'
    ]
  },

  {
    btn: 'KRS4351',
    label: 'KRS4351',
    urls: [
      'https://www.youtube.com/watch?v=bHdmf38fXfk',
      'https://www.youtube.com/watch?v=HL1KAIDpYr0',
      'https://www.youtube.com/watch?v=yguj2n9QSus',
      'https://www.youtube.com/watch?v=zyT5g7B8j60',
      'https://www.youtube.com/watch?v=aNq29hAPq0M'
    ]
  },
  {
    btn: 'KRS 4351',
    label: 'World Class JBL Speakers 10th Anniv KENRICK SOUND 4351 & McIntosh MC901　憧れのサウンドがご自宅に！ケンリックサウンド10周年仕様',
    urls: [
      'https://www.youtube.com/watch?v=mSDVnO5gFYk&t=552s',
      'https://youtu.be/bmNTCy6GDtM?si=pFjGEFEeb9WxyFxi',
      'https://www.youtube.com/results?search_query=%E6%9C%80%E9%AB%98%E5%B3%B0%E3%82%B9%E3%83%94%E3%83%BC%E3%82%AB%E3%83%BC%E3%80%80%E5%9C%A7%E5%B7%BB%E3%80%80KRS4351'
    ]
  },
  {
    btn: 'アルニコ4351',
    label: 'オールアルニコ 4345 4インチBe',
    urls: [
      'https://www.youtube.com/watch?v=gxOIY2fgzzU',
      'https://www.youtube.com/watch?v=tXDKI9RgeXc',
      'https://www.youtube.com/watch?v=xiNfP6HfxVo',
      'https://www.youtube.com/watch?v=SkqIv7rqV6M',
      'https://www.youtube.com/watch?v=KkBONwQptGk',
      'https://www.youtube.com/watch?v=IBOAq38RuAM',
      'https://www.youtube.com/watch?v=cHgqVmErXgE',
      'https://www.youtube.com/watch?v=44U6xqzlO5w',
      'https://www.youtube.com/watch?v=gkYxfZpCea8',
      'https://www.youtube.com/watch?v=RU1rDibnrbk'
    ]
  },
  {
    btn: '岡野昭仁。歌唱力がカンストするとこうなるって知ってた？　　　　　　　　',
    label: 'アカペラ最強',
    urls: [
      'https://www.youtube.com/shorts/LFRgAkNSpdg'
    ]
  },
  {
    btn: 'Bass Drops',
    label: 'Bass Drops',
    urls: [
      'https://www.youtube.com/watch?v=hRC2cXbeocw'
    ]
  },
{
    btn: 'Digitalconcerthall',
    label: 'デジタルコンサートホール',
    urls: [
      'https://www.digitalconcerthall.com/ja'
    ]
  },
{
    btn: 'パガーニ　David Garrett - Paganini Caprice Nº 24',
    label: 'paga-ni',
    urls: [
      'https://www.youtube.com/watch?v=ITzcZia7fsQ&list=RDITzcZia7fsQ&start_radio=1'
    ]
  },{
    btn: 'パガーニ　N.Paganini:Caprice No.24 “Thema”#ヴァイオリニスト',
    label: 'パガーニ　N.Paganini:Caprice No.24 “Thema”#ヴァイオリニスト',
    urls: [
      'https://youtube.com/shorts/SfFoTQF9WPE?si=ziGojL0jEKte52ie'
    ]
  },
  {
    btn: 'パパっ子あおいちゃん',
    label: 'パパっ子あおいちゃん',
    urls: [
      'https://www.youtube.com/shorts/vXl0uoGnLC4',
      'https://www.youtube.com/shorts/M8XoS_8aDVA',
      'https://www.youtube.com/results?search_query=%E3%81%8A%E4%BB%95%E4%BA%8B%E8%A1%8C%E3%81%8B%E3%81%AA%E3%81%84%E3%81%A7'
  ]
  },
  {
    btn: 'ラウンドアバウト　環状交差点',
    label: 'ラウンドアバウト　環状交差点',
    urls: [
      'https://www.youtube.com/results?search_query=%E3%83%A9%E3%82%A6%E3%83%B3%E3%83%89%E3%82%A2%E3%83%90%E3%82%A6%E3%83%88+%E7%92%B0%E7%8A%B6%E4%BA%A4%E5%B7%AE%E7%82%B9'
    ]
  },
{
    btn: '懸垂式モノレールの緊急脱出',
    label: '懸垂式モノレール',
    urls: [
      'https://www.youtube.com/results?search_query=%E6%87%B8%E5%9E%82%E5%BC%8F%E3%83%A2%E3%83%8E%E3%83%AC%E3%83%BC%E3%83%AB+%E7%B7%8A%E6%80%A5%E8%84%B1%E5%87%BA'
    ]
  },

  {
    btn: '牛糞の堆肥（たいひ）化　循環農法　有機土壌　米ぬか　納豆菌　酵母菌　乳酸菌',
    label: '牛糞の堆肥（たいひ）化',
    urls: [
      'https://www.youtube.com/results?search_query=%E7%89%9B%E7%B3%9E%E3%81%AE%E5%A0%86%E8%82%A5%EF%BC%88%E3%81%9F%E3%81%84%E3%81%B2%EF%BC%89%E5%8C%96%E3%80%80%E6%B3%A8%E6%84%8F%E3%80%80%E3%83%90%E3%82%AF%E3%83%81%E3%83%A3%E3%83%BC%E3%80%80%E5%BE%AA%E7%92%B0%E8%BE%B2%E6%B3%95%E3%80%80%E6%9C%89%E6%A9%9F%E5%9C%9F%E5%A3%8C%E3%80%80%E7%B1%B3%E3%81%AC%E3%81%8B%E3%80%80%E7%B4%8D%E8%B1%86%E8%8F%8C%E3%80%80%E9%85%B5%E6%AF%8D%E8%8F%8C%E3%80%80%E4%B9%B3%E9%85%B8%E8%8F%8C%E3%80%80'
    ]
  },
  
{
    btn: '神道',
    label: 'NATARIE PORTMAN',
    urls: [
      'https://www.youtube.com/watch?v=Ywhs17jhxec',
      'https://www.youtube.com/shorts/t57FbTpjOBM',
      'https://www.youtube.com/watch?v=fUtm2ddH8kk',
      'https://www.youtube.com/watch?v=yArA3iJZk1k',
      'https://www.youtube.com/shorts/t4qDKTlkeK0',
      'https://www.youtube.com/watch?v=_PxhV6s8Wso',
      'https://www.youtube.com/results?search_query=%E7%A5%9E%E7%A4%BE%E4%BB%8F%E9%96%A3'
    ]
  },
  {
    btn: 'オアスペ日本が救世主',
    label: 'オアスペ　日本人の正体　救世主',
    urls: [
      'https://youtu.be/J79k0z0bFb4?si=RWMvFF6ew_OQMOG1',
      'https://www.youtube.com/embed/J79k0z0bFb4',
      'https://www.youtube.com/results?search_query=%E3%82%AA%E3%82%A2%E3%82%B9%E3%83%9A%E3%80%80%E6%97%A5%E6%9C%AC%E4%BA%BA%E3%81%AE%E6%AD%A3%E4%BD%93%E3%80%80%E6%95%91%E4%B8%96%E4%B8%BB'
      
    ]
  },
   
{
    btn: 'エジプトとインカの地下から日本語の石板 / Japanese stone tablets found underground in Egypt and the Inca civilization.',
    label: 'エジプトとインカの地下から日本語の石板',
    urls: [
      'https://youtu.be/C8Szkx4ILwQ?si=d89IMnIxO6SsnDYH'
    ]
  },
  {
    btn: '解明されてきたUFO技術３選',
    label: '解明されてきたUFO技術３選',
    urls: [
      'https://www.youtube.com/shorts/FDSJqS1MBwg'
    ]
  },
  {
    btn: 'グレート・テイキングとは？　それを防ぐには？',
    label: 'グレート・テイキングとは？',
    urls: [
      'https://www.youtube.com/results?search_query=%E3%82%B0%E3%83%AC%E3%83%BC%E3%83%88%E3%83%BB%E3%83%86%E3%82%A4%E3%82%AD%E3%83%B3%E3%82%B0'
    ]
  },
  {
    btn: 'What is The Great Taking? How can it be prevented?',
    label: 'The Great Taking',
    urls: [
      'https://www.youtube.com/results?search_query=The+Great+Taking'
    ]
  },

  {
    btn: 'Cancer Therapy1',
    label: 'Cancer Therapy1',
    urls: [
      'https://www.youtube.com/watch?v=j_-8ifQauSI',
      'https://www.youtube.com/watch?v=9zA_vZ_FD9w',
      'https://www.youtube.com/watch?v=9KqdkTxtjKM',
      'https://www.youtube.com/shorts/9hV4Cka33QY',
      'https://www.youtube.com/watch?v=MNg_FyFAYMQ',
      'https://www.youtube.com/results?search_query=%E9%87%8D%E6%9B%B9%E6%B0%B4%E3%81%A8%E3%82%AF%E3%82%A8%E3%83%B3%E9%85%B8%E6%B0%B4%E3%82%92%E9%A3%B2%E3%82%93%E3%81%A7%E3%82%AC%E3%83%B3%E6%B2%BB%E7%99%82%E3%80%80Citric+Acid%E3%80%80%EF%BC%86%E3%80%80Baking+Soda%E3%80%80WATER+for+Citric+Acid+drink+for+Cancer+therapy'
    ]
  },
  {
    btn: 'Cancer Therapy2',
    label: 'Cancer Therapy2',
    urls: [
      'https://www.youtube.com/shorts/Q4AVdrv7AIA',
      'https://www.youtube.com/watch?v=r1yAtM9fIh8',
      'https://www.youtube.com/watch?v=ZKRBr5Zb6uY',
      'https://www.youtube.com/watch?v=lp-MB9cnEEI',
      'https://www.youtube.com/shorts/k9SKDS_aE30',
      'https://www.youtube.com/watch?v=pd5coVZ8VPs',
      'https://www.youtube.com/watch?v=RZjF9TCjoWo',
      'https://www.youtube.com/shorts/eRBwweOtpTI',
      'https://www.youtube.com/watch?v=c35-ApV5PmA',
      'https://www.youtube.com/shorts/5GlMITvrr1I',
      'https://www.youtube.com/results?search_query=A+Cancer+Treatment+Using+Bananas+%26+Pineapple+%26+Bufferin+A+%26+Aspirin'
    ]
  },
  {
    btn: '大黒摩季',
    label: '大黒摩季',
    urls: [
      'https://www.youtube.com/results?search_query=%E5%A4%A7%E9%BB%92%E6%91%A9%E5%AD%A3%E3%80%80%E3%83%92%E3%83%83%E3%83%88%E6%9B%B2%E3%80%80%E3%83%99%E3%82%B9%E3%83%88'
    ]
  },
  {
    btn: '山口百恵',
    label: '山口百恵　ヒット曲　ベスト',
    urls: [
      'https://www.youtube.com/results?search_query=%E5%B1%B1%E5%8F%A3%E7%99%BE%E6%81%B5%E3%80%80%E3%83%92%E3%83%83%E3%83%88%E6%9B%B2%E3%80%80%E3%83%99%E3%82%B9%E3%83%88'
    ]
  },
 
  {
    btn: '岡野昭仁',
    label: '玉置浩二&ポルノグラフティ（岡野昭仁）『サウダージ』　＃music ＃ポルノグラフティ　＃玉置浩二',
    urls: [
      'https://www.youtube.com/shorts/65HmcYsqUcI',
      'https://www.youtube.com/results?search_query=%E5%B2%A1%E9%87%8E%E6%98%AD%E4%BB%81'
    ]
  },
{
    btn: 'NO JUMBO JET 9.11',
    label: 'NO JUMBO JET 9.11',
    urls: [
      'https://www.youtube.com/watch?v=jBiP_W29_fM&list=PLCjojjmWc-Ps5TZyVEh6z_UcZqjautila'
    ]
  },



  
 
  
  
  
  
  {
    btn: '$800,000 Audio System',
    label: '$800,000 Audio System',
    urls: [
      'https://ameblo.jp/www-aon/entry-12977674743.html'
    ]
  },
  {
    btn: 'B&W Nautilus',
    label: 'B&W Nautilus speakers',
    urls: [
      'https://www.youtube.com/results?search_query=B%2526W+Nautilus+speakers'
    ]
  },
  {
    btn: 'B&W 800 801',
    label: 'B&W 800 801 speakers',
    urls: [
      'https://www.youtube.com/results?search_query=B%2526W+800+801'
    ]
  },
  {
    btn: 'B&W 805 705',
    label: 'B&W 805 705',
    urls: [
      'https://www.youtube.com/results?search_query=B%2526W+805+705'
    ]
  },
  {
    btn: 'B&W 704',
    label: 'B&W 704',
    urls: [
      'https://www.youtube.com/results?search_query=B%2526W+704'
    ]
  },
  {
    btn: 'ESD Acoustic Dragon1',
    label: 'ESD Acoustic Dragon',
    urls: [
      'https://www.youtube.com/shorts/8Ju6OEg1da4',
      'https://www.youtube.com/shorts/XC3vBVYpMPQ',
      'https://www.youtube.com/watch?v=x6PJXsFeWvo',
      'https://www.youtube.com/watch?v=05lqO38PDO8'
      
    ]
  },
  {
    btn: 'ESD Acoustic Dragon2',
    label: 'ESD Acoustic Dragon',
    urls: [
      'https://www.youtube.com/watch?v=zbj9TfJZrmE',
      'https://www.youtube.com/watch?v=kiAFzNZbKCY',
      'https://www.youtube.com/watch?v=e4BInrcX_Mg'
    ]
  },
  {
    btn: 'World Wide Shipping. ESD Acoustic Super Dragon',
    label: 'Shop. ESD Acoustic Super Dragon',
    urls: [
      'https://esdacoustic.store/collections/speaker/products/super-dragon'
    ]
  },
  
  {
    btn: 'TONOさんPART1【驚愕！】空間そのものがスピーカーだ！',
    label: 'TONO1',
    urls: [
      'https://www.youtube.com/watch?v=ufGJUrNDmdA'
    ]
  },
  {
    btn: 'TONOさんPART2【衝撃！】オーディオ畑',
    label: 'TONO',
    urls: [
      'https://www.youtube.com/watch?v=jSp-q5i1RrI'
    ]
  },
   
 
  

{
    btn: 'JBL4345（KRS）アルニコ',
    label: 'JBL KRS',
    urls: [
      'https://www.youtube.com/results?search_query=JBL%E3%80%804345%E3%80%80%E3%82%A2%E3%83%AB%E3%83%8B%E3%82%B3'
    ]
  },
{
    btn: 'JBL custom',
    label: 'JBL KRS',
    urls: [
      'https://www.youtube.com/results?search_query=Best+HiFi+High-End+JBL+custom+cabinet+By+Lansing'
    ]
  },
  {
    btn: 'KRS2401',
    label: 'KRS2401',
    urls: [
      'https://youtube.com/results?sp=mAEA&search_query=%E5%AE%8C%E6%88%90%EF%BC%81%E3%82%A8%E3%82%AF%E3%82%B9%E3%82%AF%E3%83%AB%E3%83%BC%E3%82%B7%E3%83%962401%E5%9E%8B%E3%82%B1%E3%83%B3%E3%83%AA%E3%83%83%E3%82%AF%E3%82%B5%E3%82%A6%E3%83%B3%E3%83%89%E3%82%B9%E3%83%94%E3%83%BC%E3%82%AB%E3%83%BC%E3%80%80Exclusive+2401+Style+KENRICK+Speakers+JBL+2231A+%2B+375+%2B+075+Completed'
    ]
  },
  {
    btn: 'POLK AUDIO R700BRN',
    label: 'POLK AUDIO R700BRN',
    urls: [
      'https://www.youtube.com/results?search_query=POLK+AUDIO+R700BRN'
    ]
  },
  {
    btn: '$1 Million Dollars Audio',
    label: '$1 Million Dollars Audio',
    urls: [
      'https://ameblo.jp/www-aon/entry-12977576532.html'
    ]
  },
  {
    btn: 'D412EX',
    label: 'D412EX',
    urls: [
      'https://www.youtube.com/results?search_query=D412EX'
    ]
  },
  {
    btn: 'Custom-made speakers',
    label: 'Custom-made speakers',
    urls: [
      'https://www.google.com/search?q=Custom-made+speakers&sca_esv=f76dbb9d142d848d&sxsrf=ANbL-n4WcpSNZL_UBAywFoRcSzND9XMYRA%3A1780924073445&ei=qb4mauLjGpHi1e8Pm7qU4Qg&biw=958&bih=910&ved=0ahUKEwii3JOW2_eUAxURcfUHHRsdJYwQ4dUDCBA&oq=Custom-made+speakers&gs_lp=Egxnd3Mtd2l6LXNlcnAiFEN1c3RvbS1tYWRlIHNwZWFrZXJzMgQQABgeMgQQABgeMgQQABgeMgYQABgeGAoyBhAAGAgYHjIGEAAYCBgeMgYQABgIGB4yBhAAGAgYHjIGEAAYCBgeMgYQABgIGB5IgQlQAFgAcAB4AZABAJgBX6ABX6oBATG4AQzIAQD4AQL4AQGYAgGgAmWYAwCSBwMwLjGgB8kDsgcDMC4xuAdlwgcDMi0xyAcEgAgB&sclient=gws-wiz-serp'
    ]
  },
  {
    btn: 'オーダーメイドスピーカー',
    label: 'オーダーメイドスピーカー',
    urls: [
      'https://www.google.com/search?q=%E3%82%AA%E3%83%BC%E3%83%80%E3%83%BC%E3%83%A1%E3%82%A4%E3%83%89%E3%82%B9%E3%83%94%E3%83%BC%E3%82%AB%E3%83%BC&rlz=1C1HKFL_jaJP1208JP1208&oq=&gs_lcrp=EgZjaHJvbWUqCQgAEEUYOxjCAzIJCAAQRRg7GMIDMgkIARBFGDsYwgMyCQgCEEUYOxjCAzIJCAMQRRg7GMIDMgkIBBBFGDsYwgMyCQgFEEUYOxjCAzIJCAYQRRg7GMIDMgkIBxBFGDsYwgPSAQkxNjY4ajBqMTWoAgiwAgE&sourceid=chrome&ie=UTF-8'
    ]
  },
   {
    btn: '自作DIYスピーカー',
    label: '自作DIYスピーカー',
    urls: [
      'https://www.google.com/search?q=%E8%87%AA%E4%BD%9CDIY%E3%82%B9%E3%83%94%E3%83%BC%E3%82%AB%E3%83%BC&sca_esv=47b14df0f15d899c&biw=958&bih=854&sxsrf=ANbL-n5oGDt8pBNM9ecVTaXvPtVw1aULLQ%3A1780864747243&ei=69Ylat6_DtSKvr0PmbjoqQY&ved=0ahUKEwie4ZuV_vWUAxVUha8BHRkcOmUQ4dUDCBA&uact=5&oq=%E8%87%AA%E4%BD%9CDIY%E3%82%B9%E3%83%94%E3%83%BC%E3%82%AB%E3%83%BC&gs_lp=Egxnd3Mtd2l6LXNlcnAiGOiHquS9nERJWeOCueODlOODvOOCq-ODvDIFEAAY7wUyBRAAGO8FMgUQABjvBUisL1DdJljELHADeACQAQCYAXOgAZsCqgEDMi4xuAEDyAEA-AEBmAIGoAKtAsICCBAAGO8FGLADwgILEAAYgAQYogQYsAPCAgUQIRigAZgDAIgGAZAGBZIHAzUuMaAHggSyBwMyLjG4B6QCwgcDMC42yAcLgAgB&sclient=gws-wiz-serp'
    ]
  },
   
  {
    btn: 'KENRICK SOUND',
    label: 'KENRICK SOUND',
    urls: [
      'https://www.google.com/search?q=KENRICK+SOUND&sca_esv=47b14df0f15d899c&biw=958&bih=854&sxsrf=ANbL-n70NNOAL8bMbTVyP5Ww6AS8CksjrQ%3A1780864834571&ei=QtclavnGIpCNvr0P8di1mQM&ved=0ahUKEwj57-2-_vWUAxWQhq8BHXFsLTMQ4dUDCBA&uact=5&oq=KENRICK+SOUND&gs_lp=Egxnd3Mtd2l6LXNlcnAiDUtFTlJJQ0sgU09VTkQyBRAAGIAEMgUQABiABDIFEAAYgAQyBRAAGIAEMgQQABgeMgQQABgeMgQQABgeMgQQABgeMgQQABgeMgQQABgeSOqTAlDj3QFY1I8CcAN4AZABAJgBYaABlQiqAQIxM7gBA8gBAPgBAZgCD6AC3wioAgDCAgoQABhHGNYEGLADwgINEAAYgAQYBBixAxiDAcICEBAAGIAEGIoFGAQYsQMYgwHCAgcQABiABBgEwgIKEAAYgAQYigUYQ8ICEBAAGIAEGIoFGEMYsQMYgwHCAg0QABiABBiKBRhDGLEDwgIKEAAYgAQYBBixA8ICDRAAGIAEGIoFGAQYsQOYAwHxBXqmoL9x97iAiAYBkAYKkgcEMTQuMaAH4CeyBwQxMi4xuAfUCMIHBjAuMS4xNMgHOYAIAQ&sclient=gws-wiz-serp'
    ]
  },
  {
    btn: 'LINN　LP12',
    label: 'LINN　LP12',
    urls: [
      'https://www.youtube.com/results?search_query=LINN%E3%80%80LP12'
    ]
  },
  {
    btn: 'LINN',
    label: 'LINN',
    urls: [
      'https://linn.jp/'
    ]
  },
  {
    btn: 'アンプとは？DACとは？オーディオ初心者にも分かるように解説',
    label: 'アンプとは？DACとは？オーディオ初心者にも分かるように解説',
    urls: [
      'https://ameblo.jp/www-aon/entry-12977609426.html'
    ]
  },
  {
    btn: 'UESGI　上杉 真空管アンプ',
    label: '上杉',
    urls: [
      'https://www.youtube.com/results?search_query=UESGI%E3%80%80%E4%B8%8A%E6%9D%89+%E7%9C%9F%E7%A9%BA%E7%AE%A1%E3%82%A2%E3%83%B3%E3%83%97'
    ]
  },
  {
    btn: 'UESGI　上杉 アンプ',
    label: '上杉',
    urls: [
      'https://www.youtube.com/results?search_query=UESGI%E3%80%80%E4%B8%8A%E6%9D%89+%E3%82%A2%E3%83%B3%E3%83%97'
    ]
  },
  {
    btn: 'UESGI　上杉　フォノアンプ',
    label: 'UESGI　上杉　フォノアンプ',
    urls: [
      'https://www.youtube.com/results?search_query=UESGI%E3%80%80%E4%B8%8A%E6%9D%89%E3%80%80%E3%83%95%E3%82%A9%E3%83%8E%E3%82%A2%E3%83%B3%E3%83%97'
    ]
  },
  {
    btn: 'Many people who purchase an Accuphase preamplifier or integrated amplifier seem to feel at first that its highly detailed sound represents the ultimate in audio quality. However, that impression is often strongest only in the beginning.When listening slowly and casually over a long period of time, some listeners may find the Accuphase sound easier to tire of. In contrast, this video discusses how a system consisting of a UESGI preamplifier, a Luxman power amplifier, and a UESGI phono amplifier can remain enjoyable for years, providing a sound that listeners never seem to grow tired of and always want to keep listening to.',
    label: '上杉 真空管アンプ　UESGI　フォノアンプ',
    urls: [
      'https://www.youtube.com/watch?v=lubUnMAsWiA',
      'https://www.youtube.com/watch?v=mXhvklqxcbM',
      'https://www.youtube.com/watch?v=t8WN8EBs3tQ'
    ]
  },
   {
    btn: 'UESGI（上杉研究所）2',
    label: 'UESGI（上杉研究所）2',
    urls: [
      'http://www.uesugilab.co.jp/'
    ]
  },
  {
    btn: 'SPEC RPA-MG1000 / RPA-MG3000（国産最高峰の超弩級ハイエンドアンプ）日本の高級オーディオメーカー、スペック株式会社(SPEC)のフラグシップ・パワーアンプ。アンプ本体と巨大な外付け電源ユニットが同一サイズのウッドパネル筐体で横並びになる特徴的なスタイルで、モノラルペア（計4筐体）で税込約1,000万円に達する。',
    label: 'SPEC RPA-MG1000 RPA-MG3000',
    urls: [
      'https://aon.tokyo/#spec'
    ]
  },
  {
    btn: 'SPEC RPA-MG1000 RPA-MG3000 RSA-BW1（Google画像検索結果）',
    label: 'SPEC RPA-MG1000 RPA-MG3000 画像検索',
    urls: [
      'https://www.google.com/search?tbm=isch&q=SPEC%20RPA-MG1000%20RPA-MG3000%20RSA-BW1'
    ]
  },
  {
    btn: 'McIntosh Amplifier（マッキントッシュ、ブルーアイズで有名な米国の高級オーディオブランド）',
    label: 'McIntosh Amplifier',
    urls: [
      'https://ameblo.jp/www-aon/entry-12976022104.html'
    ]
  },
  {
    btn: 'Pass Labs USA（Google検索結果）',
    label: 'Pass Labs USA',
    urls: [
      'https://www.google.com/search?q=Pass%20Labs%20USA'
    ]
  },
  {
    btn: 'Pass Labs Japan（日本正規代理店、株式会社エレクトリ、Google検索結果）',
    label: 'Pass Labs Japan',
    urls: [
      'https://www.google.com/search?q=Pass%20Labs%20%E6%97%A5%E6%9C%AC%E6%AD%A3%E8%A6%8F%E4%BB%A3%E7%90%86%E5%BA%97%20%E3%82%A8%E3%83%AC%E3%82%AF%E3%83%88%E3%83%AA'
    ]
  },
  {
    btn: 'Accuphase',
    label: 'Accuphase',
    urls: [
      'https://www.accuphase.co.jp/'
    ]
  },
  {
    btn: 'LUXMAN',
    label: 'LUXMAN',
    urls: [
      'https://www.luxman.co.jp/'
    ]
  },
  {
    btn: 'YAMAHA',
    label: 'YAMAHA',
    urls: [
      'https://jp.yamaha.com/index.html'
    ]
  },
  
  {
    btn: 'FOSTEX',
    label: 'FOSTEX',
    urls: [
      'https://www.fostex.jp/'
    ]
  },
  


  
 
   
  {
    btn: '政府の犯罪の告発者を情報統制する法案可決？',
    label: '情報統制法？',
    urls: [
      'https://www.youtube.com/results?search_query=%E5%9B%BD%E5%AE%B6%E6%83%85%E5%A0%B1%E5%B1%80%E8%A8%AD%E7%BD%AE%E6%B3%95%E6%A1%88%E3%80%80%E4%BA%BA%E6%A8%A9%E7%84%A1%E8%A6%96%E3%80%80%E9%81%95%E6%B3%95'
    ]
  },
  
 
{
    btn: '自民',
    label: '国際的に、戦争屋の一掃で自民党も解体か？',
    urls: [
      'https://www.youtube.com/watch?v=0OGm-P-1wpg'
    ]
  },
  
  {
    btn: '農林中金100兆円を朝鮮韓国日本政府が泥棒！',
    label: '農林中金　100兆円　政府の犯罪',
    urls: [
      'https://www.youtube.com/results?search_query=%E8%BE%B2%E6%9E%97%E4%B8%AD%E9%87%91%E3%80%80100%E5%85%86%E5%86%86%E3%80%80%E6%94%BF%E5%BA%9C%E3%81%8C%E6%B3%A5%E6%A3%92'
    ]
  },
  {
    btn: '岸田と石破',
    label: '#平井宏治 #バイデン',
    urls: [
      'https://www.youtube.com/embed/1WGNmeQqYVs'
    ]
  },
  
  {
    btn: 'デジタル政府化の公務員リストラで財政健全化で少子高齢化予算確保',
    label: 'デジタル政府化',
    urls: [
      'https://www.youtube.com/results?search_query=%E6%94%BF%E5%BA%9C%E3%82%84%E3%81%8A%E5%BD%B9%E6%89%80%E3%81%AE%E3%83%87%E3%82%B8%E3%82%BF%E3%83%AB%E3%82%AC%E3%83%90%E3%83%A1%E3%83%B3%E3%83%88%E5%8C%96%E3%81%8C%E9%87%8D%E8%A6%81'
    ]
  },
  
  {
    btn: '今井美樹　CLASSICAL IVORY',
    label: '今井美樹　CLASSICAL IVORY',
    urls: [
      'https://www.youtube.com/playlist?list=PLLjWd3ELQ0p3e3qQ8CqPYnJAD6D4EDL5z'
    ]
  },
  {
    btn: '小田和正　たしかなこと',
    label: '小田和正 たしかなこと',
    urls: [
      'https://www.youtube.com/results?search_query=%E5%B0%8F%E7%94%B0%E5%92%8C%E6%AD%A3+%E3%81%9F%E3%81%97%E3%81%8B%E3%81%AA%E3%81%93%E3%81%A8'
    ]
  },

  {
    btn: 'RIE UTAGOKORO（歌心りえ）',
    label: 'RIE UTAGOKORO（歌心りえ）',
    urls: [
      'https://www.youtube.com/watch?v=O1fY5NJlwCY&list=RDO1fY5NJlwCY&start_radio=1',
      'https://www.youtube.com/watch?v=vPGm2q79px4&list=RDvPGm2q79px4&start_radio=1',
      'https://www.youtube.com/watch?v=iC1Y-1pwbm0&list=RDiC1Y-1pwbm0&start_radio=1',
      'https://www.youtube.com/watch?v=qVymStzDEjU&list=RDqVymStzDEjU&start_radio=1',
      'https://www.youtube.com/watch?v=3DrVc07KdyQ&list=RD3DrVc07KdyQ&start_radio=1',
      'https://www.youtube.com/watch?v=u2-aAlOPzIY&list=RDu2-aAlOPzIY&start_radio=1',
      'https://www.youtube.com/watch?v=vVzQVcnib1w&list=RDvVzQVcnib1w&start_radio=1',
      'https://www.youtube.com/watch?v=6lrejTJEWWY&list=RD6lrejTJEWWY&start_radio=1',
      'https://www.youtube.com/results?search_query=%E6%AD%8C%E5%BF%83%E3%82%8A%E3%81%88'
    ]
  },

  {
    btn: '東亜樹',
    label: '東亜樹',
    urls: [
      'https://www.youtube.com/watch?v=dRQl07pSfpU&list=RDdRQl07pSfpU&start_radio=1',
      'https://www.youtube.com/watch?v=rxu7SU53zJ4&list=RDrxu7SU53zJ4&start_radio=1',
      'https://www.youtube.com/watch?v=FNUKj6qMQZw&list=RDFNUKj6qMQZw&start_radio=1'
    ]
  },

  {
    btn: '高橋洋子',
    label: 'YOUKO TAKAHASHI',
    urls: [
      'https://www.youtube.com/watch?v=MwcmUj09zGw'
    ]
  },
  
  {
    btn: '鈴木瑛美子',
    label: '鈴木瑛美子',
    urls: [
      'https://www.youtube.com/results?search_query=%E9%88%B4%E6%9C%A8%E7%91%9B%E7%BE%8E%E5%AD%90'
    ]
  },
  {
    btn: 'MISIA',
    label: 'MISIA',
    urls: [
      'https://www.youtube.com/watch?v=4gv6Q_xg8_w&list=RD4gv6Q_xg8_w&start_radio=1',
      'https://www.youtube.com/watch?v=Iintu_NTwk8&list=RDIintu_NTwk8&start_radio=1',
      'https://www.youtube.com/watch?v=4pD9K_14TEE&list=RD4pD9K_14TEE&start_radio=1',
      'https://www.youtube.com/watch?v=ZtraHjuuDPI&list=RDZtraHjuuDPI&start_radio=1',
      'https://www.youtube.com/watch?v=5Wb49KmCHBQ&list=PLwUezF_R28ItgRJql3emMv5O9m95a3QT5&index=12',
      'https://www.youtube.com/watch?v=efqBnrR1RjU&list=RDefqBnrR1RjU&start_radio=1',
      'https://www.youtube.com/results?search_query=MISIA'
    ]
  },
  {
    btn: '玉置浩二　デュエット　　　　　　　　',
    label: '玉置浩二',
    urls: [
       'https://www.youtube.com/results?search_query=%E7%8E%89%E7%BD%AE%E6%B5%A9%E4%BA%8C+%E3%83%87%E3%83%A5%E3%82%A8%E3%83%83%E3%83%88'
    ]
  },  
  {
    btn: '玉置浩二',
    label: '玉置浩二',
    urls: [
      'https://www.youtube.com/watch?v=VcRrGSzBWiE&list=RDVcRrGSzBWiE&start_radio=1',
      'https://www.youtube.com/watch?v=zH5PH8ZfUsM&list=RDzH5PH8ZfUsM&start_radio=1',
      'https://www.youtube.com/watch?v=dl9zXiUPulE&list=RDdl9zXiUPulE&start_radio=1',
      'https://www.youtube.com/watch?v=e8nu6LpC8ts&list=RDe8nu6LpC8ts&start_radio=1',
      'https://www.youtube.com/watch?v=BRGv9hN6XD4&list=PLohn0U8RfxxS-GIgWz-pf29bQqLSrwzBn',
      'https://www.youtube.com/watch?v=-JQ2TtHtYLc&list=PLohn0U8RfxxS-GIgWz-pf29bQqLSrwzBn&index=2',
      'https://www.youtube.com/results?search_query=%E7%8E%89%E7%BD%AE%E6%B5%A9%E4%BA%8C'
    ]
  },     

  {
    btn: '三田りょう',
    label: '三田りょう',
    urls: [
      'https://www.youtube.com/results?search_query=%E4%B8%89%E7%94%B0%E3%82%8A%E3%82%87%E3%81%86'
      
    ]
  },
  
  
  
 
  
  {
    
    btn: '日本',
    label: '日本食　観光名所　温泉',
    urls: [
      'https://www.youtube.com/results?search_query=%E6%97%A5%E6%9C%AC%E9%A3%9F%E3%80%80%E8%A6%B3%E5%85%89%E5%90%8D%E6%89%80%E3%80%80%E6%B8%A9%E6%B3%89'
   ]
  }, 
  {
    btn: '風呂　　　　　　　　　　　　　　',
    label: 'お風呂',
    urls: [
      'https://www.youtube.com/watch?v=ai04y5vZGL4',
      'https://www.youtube.com/watch?v=AphKpwtjOZ0',
      'https://www.youtube.com/results?search_query=%E6%B8%A9%E6%B3%89%E6%97%85%E8%A1%8C'
   ]
  }, 

  {
    btn: 'サウナ',
    label: 'サウナ',
    urls: [

      'https://www.youtube.com/watch?v=MJU5DYqACtE',
      'https://www.youtube.com/shorts/W4xT-JO23MY',
      'https://www.youtube.com/watch?v=BibwxWZzgrA',
      'https://www.youtube.com/watch?v=URM9kU1x_q0',
      'https://www.youtube.com/watch?v=_PxhV6s8Wso',
      'https://www.youtube.com/results?search_query=%E3%82%B5%E3%82%A6%E3%83%8A+%E6%AD%A3%E3%81%97%E3%81%84%E5%85%A5%E3%82%8A%E6%96%B9'
      ]
  },
   
  
  
    
  
  {
    btn: 'YHWH',
    label: 'NIHON のIHONをヘブライ語にするとYHWHの古代語に？',
    urls: [
      'https://www.youtube.com/watch?v=5MFwZbfpKEk',
      'https://www.youtube.com/watch?v=9MUH2gowaK8',
      'https://www.youtube.com/watch?v=VDk2TK5EI9A',
      'https://www.youtube.com/shorts/sphnufU1ElA',
      'https://www.youtube.com/shorts/90wBeIBjueg',
      'https://www.youtube.com/watch?v=vgwUuyPf6h0',
      'https://www.youtube.com/watch?v=Fv0rZSYd9Yk',
      'https://www.youtube.com/shorts/oh4wO9WuKe0',
      'https://www.youtube.com/results?search_query=%E7%A5%9E%E7%A4%BE%E4%BB%8F%E9%96%A3%E5%B7%A1%E3%82%8A'
    ]
  },
  {
    btn: '声',
    label: '',
    urls: [
      'https://www.youtube.com/watch?v=nD62Ojw8E24',
      'https://www.youtube.com/watch?v=fbRiD46xkh8',
      'https://www.youtube.com/watch?v=JbB6w-vflI0',
      'https://www.youtube.com/watch?v=NmlQF7qnOJA',
      'https://www.youtube.com/watch?v=FD67FQrlHGc',
      'https://www.youtube.com/results?search_query=%E3%83%9C%E3%82%A4%E3%82%B9%E3%83%88%E3%83%AC%E3%83%BC%E3%83%8B%E3%83%B3%E3%82%B0%E3%80%80%E3%83%93%E3%83%96%E3%83%A9%E3%83%BC%E3%83%88%E3%80%80%E3%83%96%E3%83%AC%E3%82%B9%E3%82%A2%E3%82%A6%E3%83%88%E3%80%80%E3%82%B0%E3%83%AB%E3%83%BC%E3%83%B4%E6%84%9F%E3%80%80%E5%80%8D%E9%9F%B3'
    ]
  },
  {
    btn: '足技　　　　　　　　',
    label: '',
    urls: [
      'https://www.youtube.com/shorts/83VVfYhs2lI',
      'https://www.youtube.com/watch?v=uhWIGPrKX5k',
      'https://www.youtube.com/shorts/vAccGJUiOZc',
      'https://www.youtube.com/watch?v=45UZYG5SPuE&list=RD45UZYG5SPuE&start_radio=1',
      'https://www.youtube.com/results?search_query=%E6%97%A5%E6%9C%AC%E8%AA%9E%E3%80%80%E8%8B%B1%E8%AA%9E%E3%80%80%E5%88%9D%E5%BF%83%E8%80%85%E3%80%80%E5%88%9D%E3%82%81%E3%81%A6%E3%80%80%E3%83%A0%E3%83%BC%E3%83%B3%E3%82%A6%E3%82%A9%E3%83%BC%E3%82%AF%E3%80%80%E4%B8%96%E7%95%8C',
    
    ]
  },
  {
    btn: 'KAZUMA',
    label: '',
    urls: [
      'https://www.youtube.com/watch?v=aNCrV-NiilA',
      'https://www.youtube.com/watch?v=_iLz63jln0I',
      'https://www.youtube.com/shorts/pcXfwcsIAQQ',
      'https://www.youtube.com/shorts/DmPrK_gxfZo',
      'https://www.youtube.com/shorts/kivNEY8ITJ4',
      'https://www.youtube.com/shorts/GRmJdVpi5wE',
      'https://www.youtube.com/results?search_query=%E3%82%AB%E3%82%BA%E3%83%9E+%E5%A4%9A%E8%A8%80%E8%AA%9E'
      
    ]
  },
  
];
// =====================================================================
// ★ デフォルト再生シリーズ番号（0始まり）: 0 = ナタリー・ポートマン
var DEFAULT_SERIES_INDEX = 0;
var currentSeriesIndex   = DEFAULT_SERIES_INDEX;
var currentSeriesUrls    = SEARCH_SERIES[DEFAULT_SERIES_INDEX].urls;
var currentUrlIndex      = 0;
var searchResultIds      = [];
var searchResultPage     = 0;
var currentPlayingUrl    = '';   // 現在再生中のURL（Facebook/GDrive追跡用）
var currentPlayingType   = '';   // 'youtube' | 'facebook' | 'gdrive'
// ★ [v20] 現在再生中の動画の「ストックURL由来の再生開始秒数」とその対象動画ID。
//   ストックURLに時間指定(t=...)があれば該当秒数、無ければ 0。
//   NOW PLAYING のタイトル/URLクリック時、YouTube遷移先の ?t= 付与判定に使う。
//   （v16の「現在の背景再生位置から続きを見る」仕様の代替。再生位置は使わない）
var currentStockStartSeconds = 0;
var currentStockVideoId      = '';
var fbQueueUrls          = [];   // Facebook再生キュー（上から順再生用）
var fbQueuePage          = 0;    // Facebook再生キューの現在位置
// ★ Google検索結果/ホームページ等の非再生URLを「画面遷移せずSKIPして次の動画へ」
//   進める際の無限ループ防止カウンタ。実際に動画が再生開始したら0にリセットする。
var __skipChainCount     = 0;
var __SKIP_CHAIN_MAX     = 40;
var DEFAULT_BG_VIDEO_ID  = 'mSDVnO5gFYk';  // ★ フォールバック専用 (再生候補がすべて失敗した場合のみ使用)
var SAFE_BG_VIDEO_IDS    = ['mSDVnO5gFYk', 'Ywhs17jhxec', '5MFwZbfpKEk', 'O2IMOiSCLi8'];
var safeBgRotate         = 0;
var ytBgPlayer           = null;
var adCheckTimer         = null;
var ytBgFallbackUsed     = false;
var currentSearchQuery   = '';
var ytControlsBound      = false;
var ytSearchFetchToken   = 0;
var YT_SAMPLE_VIDEO_IDS  = { "M7lc1UVf-VE": 1, "jNQXAC9IVRw": 1 };
var ytBgLoop             = false;
var ytCtxMenuBound       = false;
var ytBgLastToggleMs     = 0;
var ytCardNavBound       = false;
var ytHandoffStartPaused = false;
var __ytInitialPause     = false;  // ★ [v28] 初回起動時の最初の1本だけ頭出し一時停止
var ytRandomPool         = [];
var ytPlayedPool         = [];
var ytRandomSearchPool   = [];
var ytPlayedSearchPool   = [];
var __iframeMode         = false;
var __nowPlayingToken    = 0;
// ★ [v26] 検索結果URL「ランダム2本再生→次へ遷移」制御
var __srqIds       = [];   // 検索結果から選んだ2本のIDリスト
var __srqPlayCount = 0;    // 消化済み本数 (0→1本目再生中, 1→2本目再生中, 2→完了)
var __srqOnDone    = null; // 2本消化後に呼ぶコールバック function()
// ★ [v32] 検索結果の動画が「検索ワードと無関係でないか」を再生開始後にチェックし、
//   無関係なら最新の検索結果で一度だけ再検索する機能の状態
var __searchQuery        = '';     // 現在再生中の検索動画の検索ワード(キーワード)
var __searchRecheckUsed  = false;  // この検索につき再検索を既に1回使ったか
var __searchRelevTimer   = null;   // 関連性チェック用タイマー
// 背景で再生するフラグ。「背景で再生」チェックボックスは廃止したため常に背景再生(true)で固定。
var ytBgPlayInBackground = true;
// (旧 __krs4351FirstPlayed フラグは廃止: 起動時は SEARCH_SERIES[0].urls[0] を再生)
// ★ unifiedプールが「現シリーズ消化中」か「全シリーズ横断中」かを示すフェーズ
//    0 = 現シリーズだけのシャッフル消化中
//    1 = 現シリーズ消化済み → 全シリーズ横断シャッフル
var __unifiedPoolPhase   = 0;

// ============================================================================
// ★★★ [v33] 自動切り替えタイマー機能 ★★★
//   再生中の動画(ホームページ紹介含むシリーズ全般)が始まってから60秒後に
//   自動的に skipToNext() を呼び、次の動画/URLへ切り替える。
//   - 新しい動画の再生開始ごとに startAutoSwitchTimer() を呼んでリセット
//   - ユーザーが BACK/NEXT/シリーズボタン等を押した場合も、その操作で
//     新しい再生が始まるため自然にタイマーがリセットされる
//   - STOPボタン押下時は cancelAutoSwitchTimer() でタイマー停止
// ============================================================================
var AUTO_SWITCH_SECONDS = 60;          // 自動切り替えまでの秒数
var __autoSwitchEnabled  = true;       // 自動切り替え機能の有効フラグ
var __autoSwitchTimer    = null;       // setInterval の ID
var __autoSwitchLeft     = AUTO_SWITCH_SECONDS; // 残り秒数

function cancelAutoSwitchTimer() {
  if (__autoSwitchTimer !== null) {
    clearInterval(__autoSwitchTimer);
    __autoSwitchTimer = null;
  }
  var box = document.getElementById('introTimerBox');
  var bar = document.getElementById('introTimerBar');
  if (box) box.style.display = 'none';
  if (bar) bar.style.display = 'none';
}

function updateAutoSwitchDisplay() {
  var box = document.getElementById('introTimerBox');
  var bar = document.getElementById('introTimerBar');
  var val = document.getElementById('introTimerValue');
  if (!box || !bar || !val) return;
  if (!__autoSwitchEnabled) { box.style.display = 'none'; bar.style.display = 'none'; return; }
  box.style.display = 'block';
  bar.style.display = 'block';
  val.textContent = __autoSwitchLeft;
  bar.style.transform = 'scaleX(' + Math.max(0, __autoSwitchLeft / AUTO_SWITCH_SECONDS) + ')';
}

// 新しい動画/ページの再生が始まるたびに呼ぶ: タイマーを60秒からリスタート
function startAutoSwitchTimer() {
  cancelAutoSwitchTimer();
  if (!__autoSwitchEnabled) return;
  __autoSwitchLeft = AUTO_SWITCH_SECONDS;
  updateAutoSwitchDisplay();
  __autoSwitchTimer = setInterval(function() {
    __autoSwitchLeft--;
    if (__autoSwitchLeft <= 0) {
      cancelAutoSwitchTimer();
      // ★ 60秒経過 → 次の動画/URLへ自動切り替え
      try { skipToNext(); } catch (e) {}
      return;
    }
    updateAutoSwitchDisplay();
  }, 1000);
}

// 自動切り替えのON/OFFを切り替える(任意のボタンから呼び出し可能)
function toggleAutoSwitch() {
  __autoSwitchEnabled = !__autoSwitchEnabled;
  if (__autoSwitchEnabled) {
    startAutoSwitchTimer();
  } else {
    cancelAutoSwitchTimer();
  }
  return __autoSwitchEnabled;
}

// ★ [v34-BUG3] fetchAndCollect が navigateUrl を返した場合(ホームページ等の
//   非再生URL)にブラウザを直接遷移させる共通ヘルパー。
//   背景再生中に呼ばれる可能性もあるため、自動切り替えタイマーは止めておく。
function navigateToNonPlayableUrl(navigateUrl) {
  cancelAutoSwitchTimer();
  try { sessionStorage.setItem('__ytReturnMode', '1'); } catch (e) {}
  window.location.assign(navigateUrl);
}

// ★ YouTube操作パネル(ytBgVolumeWrap)がCLOSE中かどうかを判定する。
//   CLOSE時は volWrap に inline display:none が設定される(CLOSEボタン処理)。
//   CSS側で隠れているケースにも備えて computed style もフォールバックで確認する。
function isYtPanelClosed() {
  var volWrap = document.getElementById('ytBgVolumeWrap');
  if (!volWrap) return false;
  if (volWrap.style && volWrap.style.display === 'none') return true;
  try {
    if (window.getComputedStyle && getComputedStyle(volWrap).display === 'none') return true;
  } catch (e) {}
  return false;
}


function shuffleArray(arr) {
  var a = arr.slice();
  for (var i = a.length - 1; i > 0; i--) {
    var j = Math.floor(Math.random() * (i + 1));
    var t = a[i];
    a[i] = a[j];
    a[j] = t;
  }
  return a;
}

function resetRandomPools() {
  var urls = getValidUrls();
  ytRandomPool = shuffleArray(urls);
  ytPlayedPool = [];
}

function getNextRandomUrl() {
  if (!ytRandomPool.length) {
    ytRandomPool = shuffleArray(ytPlayedPool);
    ytPlayedPool = [];
  }
  if (!ytRandomPool.length) return null;
  var next = ytRandomPool.shift();
  ytPlayedPool.push(next);
  return next;
}

function prepareRandomSearchPool(ids) {
  ytRandomSearchPool = shuffleArray((ids || []).slice());
  ytPlayedSearchPool = [];
}

function getNextRandomSearchId() {
  if (!ytRandomSearchPool.length) {
    ytRandomSearchPool = shuffleArray(ytPlayedSearchPool);
    ytPlayedSearchPool = [];
  }
  if (!ytRandomSearchPool.length) return null;
  var next = ytRandomSearchPool.shift();
  ytPlayedSearchPool.push(next);
  return next;
}


function getCurrentYtBgVideoId() {
  try {
    if (ytBgPlayer && ytBgPlayer.getVideoData) {
      var vd = ytBgPlayer.getVideoData();
      if (vd && vd.video_id && /^[a-zA-Z0-9_-]{11}$/.test(vd.video_id)) return vd.video_id;
    }
  } catch (e) {}
  return null;
}

// ★ [v16] 現在の再生位置(秒)を取得 — ytBgPlayer が存在しない/iframeモードは 0 を返す
function getCurrentPlaybackSeconds() {
  try {
    if (ytBgPlayer && ytBgPlayer.getCurrentTime && !__iframeMode) {
      var t = ytBgPlayer.getCurrentTime();
      if (typeof t === 'number' && t > 1) return Math.floor(t);
    }
  } catch (e) {}
  return 0;
}

// ★ [v16] YouTube URL に ?t=秒 を付与して返す
//   既存の watch URL / youtu.be URL に対応。0秒の場合はそのまま返す。
function buildYtUrlWithTime(url, seconds) {
  if (!url || !seconds || seconds < 1) return url;
  try {
    var u = new URL(url);
    var host = u.hostname.replace(/^www\./, '');
    if (host === 'youtube.com' || host === 'youtu.be') {
      u.searchParams.set('t', String(seconds));
      return u.toString();
    }
  } catch (e) {}
  return url;
}

// ★ [v16] 現在再生中のYouTubeのURLを、再生位置付きで取得する
function getCurrentYtUrlWithTime() {
  try {
    var vid = getCurrentYtBgVideoId();
    if (!vid) return null;
    var sec = getCurrentPlaybackSeconds();
    var base = 'https://www.youtube.com/watch?v=' + vid;
    return buildYtUrlWithTime(base, sec);
  } catch (e) {}
  return null;
}

// ★ [v20] NOW PLAYING のタイトル/URLクリック時に開くYouTube遷移先URLを決定する。
//   仕様（v16の「背景の現在再生位置から続きを見る」を廃止し、以下に置換）:
//     ・ストックURL(元URL)に時間指定(t=...)があれば → その時間を保持して開く
//     ・時間指定がもともと無ければ            → 動画の最初(頭出し)から開く
//   ※ 再生途中であっても「現在の再生位置」は一切使わない。
function buildNowPlayingNavUrl() {
  // iframeモード(Shorts/Facebook/GDrive等)は元URLへそのまま遷移
  if (__iframeMode) {
    return (typeof currentPlayingUrl !== 'undefined' && currentPlayingUrl) ? currentPlayingUrl : null;
  }
  // 現在実際に再生中の動画IDを取得
  var vid = null;
  try { vid = getCurrentYtBgVideoId(); } catch (e) {}
  if (!vid && typeof currentPlayingUrl !== 'undefined' && currentPlayingUrl) {
    vid = extractYouTubeId(currentPlayingUrl);
  }
  if (!vid) {
    // YouTube動画IDが取れない場合は元URLへフォールバック
    return (typeof currentPlayingUrl !== 'undefined' && currentPlayingUrl) ? currentPlayingUrl : null;
  }
  var base = 'https://www.youtube.com/watch?v=' + vid;
  // ストックURLの時間指定は「その時ロードした動画」に対してのみ適用。
  // (playlist等で自動的に別動画へ進んだ場合は時間指定を引き継がず頭出し)
  if (vid === currentStockVideoId && currentStockStartSeconds > 0) {
    return base + '&t=' + currentStockStartSeconds + 's';
  }
  return base;
}

function buildYtHandoffHashString(vid, vol, loop, q, paused) {
  if (!vid || !/^[a-zA-Z0-9_-]{11}$/.test(vid)) return "";
  var v = vol | 0;
  if (v < 0) v = 0;
  if (v > 100) v = 100;
  var qs = q != null ? String(q) : "";
  return "ytbg=1&v=" + encodeURIComponent(vid) + "&vol=" + v + "&lp=" + (loop ? "1" : "0") + "&ps=" + (paused ? "1" : "0") + "&q=" + encodeURIComponent(qs);
}

function parseYtHandoffFromLocation() {
  var raw = window.location.hash;
  if (!raw || raw.length < 8) return null;
  var seg = raw.charAt(0) === "#" ? raw.slice(1) : raw;
  if (seg.indexOf("ytbg=1") === -1) return null;
  var params = {};
  seg.split("&").forEach(function(part) {
    var i = part.indexOf("=");
    if (i === -1) return;
    var k = decodeURIComponent(part.slice(0, i));
    var v = decodeURIComponent(part.slice(i + 1).replace(/\+/g, " "));
    params[k] = v;
  });
  if (params.ytbg !== "1" || !params.v) return null;
  if (!/^[a-zA-Z0-9_-]{11}$/.test(params.v)) return null;
  return params;
}

function consumeYtHandoffHash() {
  var params = parseYtHandoffFromLocation();
  if (!params) return null;
  try {
    if (window.history && window.history.replaceState) {
      var clean = window.location.pathname + window.location.search;
      window.history.replaceState(null, "", clean);
    }
  } catch (e) {}
  return params;
}

function applyYtHandoffParams(ho) {
  if (!ho || !ho.v || !/^[a-zA-Z0-9_-]{11}$/.test(ho.v)) return false;
  if (ho.q != null && ho.q !== "") {
    currentSearchQuery = ho.q;
    var si = document.getElementById("ytBgSearch");
    if (si) si.value = ho.q;
  }
  ytBgLoop = ho.lp !== "0";
  ytHandoffStartPaused = ho.ps === "1";
  var vel = document.getElementById("ytBgVolume");
  if (vel && ho.vol != null && ho.vol !== "") {
    var vv = parseInt(ho.vol, 10);
    if (!isNaN(vv) && vv >= 0 && vv <= 100) vel.value = String(vv);
  }
  updateYtTransportUi();
  return true;
}

function bindYtCardHandoffOnce() {
  if (ytCardNavBound) return;
  ytCardNavBound = true;
  document.addEventListener("click", function(ev) {
    var t = ev.target;
    if (!t || !t.closest) return;
    var a = t.closest(".card[data-lang-code]");
    if (!a) return;
    var hrefAttr = a.getAttribute("data-ac-translate-href");
    if (!hrefAttr) return;
    var vid = getCurrentYtBgVideoId();
    if (!vid) return;
    var vel = document.getElementById("ytBgVolume");
    var vol = vel ? (parseInt(vel.value, 10) || 0) : 0;
    syncQueryFromInput();
    var paused = false;
    try {
      if (ytBgPlayer && ytBgPlayer.getPlayerState && window.YT) {
        var st = ytBgPlayer.getPlayerState();
        paused = st === YT.PlayerState.PAUSED || st === YT.PlayerState.CUED;
      }
    } catch (e) {}
    var frag = buildYtHandoffHashString(vid, vol, ytBgLoop, currentSearchQuery, paused);
    if (!frag) return;
    try {
      var u = new URL(hrefAttr, window.location.href);
      // 既存hashに含まれる translateto= は破壊せずに保持してマージする
      var existingHash = (u.hash || "").replace(/^#/, "");
      var keepParts = [];
      if (existingHash) {
        var hashParts = existingHash.split("&");
        for (var hi = 0; hi < hashParts.length; hi++) {
          var hp = hashParts[hi];
          if (!hp) continue;
          // ytbg関連のパラメータは新しいfragに置き換わるため除外、それ以外(translateto等)は保持
          if (/^(ytbg|v|vol|lp|ps|q)=/.test(hp)) continue;
          keepParts.push(hp);
        }
      }
      var merged = keepParts.length ? (keepParts.join("&") + "&" + frag) : frag;
      u.hash = merged;
      a.setAttribute("data-ac-translate-href", u.toString());
    } catch (e) {
      try {
        // フォールバック: hashが取れない場合も既存のtranslateto=部分は残す
        var raw = hrefAttr || "";
        var hashIdx = raw.indexOf("#");
        var base = hashIdx === -1 ? raw : raw.slice(0, hashIdx);
        var oldHash = hashIdx === -1 ? "" : raw.slice(hashIdx + 1);
        var keep2 = [];
        if (oldHash) {
          var p2 = oldHash.split("&");
          for (var pi = 0; pi < p2.length; pi++) {
            if (!p2[pi]) continue;
            if (/^(ytbg|v|vol|lp|ps|q)=/.test(p2[pi])) continue;
            keep2.push(p2[pi]);
          }
        }
        a.setAttribute("data-ac-translate-href", base + "#" + (keep2.length ? keep2.join("&") + "&" + frag : frag));
      } catch (e2) {}
    }
  }, true);
}

function syncQueryFromInput() {
  var inp = document.getElementById("ytBgSearch");
  var q = inp ? String(inp.value || "").trim() : "";
  if (!q && currentSeriesUrls && currentSeriesUrls.length) q = currentSeriesUrls[0];
  currentSearchQuery = q;
}

function syncVolumeFromSlider(retriesLeft) {
  var el = document.getElementById("ytBgVolume");
  var p = ytBgPlayer;
  if (!el) return;
  if (!p || typeof p.setVolume !== 'function') {
    // ★ [v34-BUG1] 起動直後の最初の動画は YT.Player インスタンスが
    //   生成されてもAPIメソッドがまだ使えない瞬間があり、setVolume/unMute が
    //   無反応(無視)になって「音量調整が効かない」状態のまま固まっていた。
    //   → プレイヤーが使えるようになるまで少し待って再試行する。
    if (retriesLeft === undefined) retriesLeft = 10; // 約3秒間リトライ
    if (retriesLeft > 0) setTimeout(function() { syncVolumeFromSlider(retriesLeft - 1); }, 300);
    return;
  }
  var v = parseInt(el.value, 10) || 0;
  try {
    // ★ [v36-BUG1] ゲートを __wantAudio(音を出したい意思)で判定する。
    //   意思が無い間(=最初の動画・まだ誰も触っていない)はミュート維持。
    //   v35は __audioUnlocked(確定)で判定していたが、起動直後にスライダーを触ると
    //   確定フラグだけ先に立って実際はミュートのまま固まる不具合があった。
    if (!__wantAudio) {
      p.setVolume(v > 0 ? v : 50);
      p.mute();
      return;
    }
    if (v > 0) {
      p.unMute();
      p.setVolume(v);
      __audioUnlocked = true; // ★ ここまで来たら確実にアンミュート成立
    } else {
      p.setVolume(0);
      p.mute();
    }
  } catch (e) {
    // ★ プレイヤーがまだ内部初期化中で例外が出た場合もリトライする
    if (retriesLeft === undefined) retriesLeft = 10;
    if (retriesLeft > 0) setTimeout(function() { syncVolumeFromSlider(retriesLeft - 1); }, 300);
  }
}

// ============================================================================
// ★★★ [v35-BUG1] 最初の動画の音量が効かないBUGの本修正 ★★★
//   原因: 起動時の最初の YT.Player は autoplay=1 で生成されるが、
//         ユーザー操作(ジェスチャ)が無い状態ではブラウザの自動再生ポリシーにより
//         「ミュート状態でのみ自動再生」が許可される。YouTubeプレイヤーはこの制約下で
//         自動的にミュートして再生を開始するため、API経由の unMute()/setVolume() を
//         呼んでも音が戻らない(=「最初の動画だけ音量が効かない」)状態になっていた。
//   修正: 最初の1回のユーザー操作(クリック/タップ/キー入力)を全画面で捕捉し、
//         そのジェスチャ内で unMute()+setVolume() を実行して音声をアンロックする。
//         これによりブラウザがその後の音声再生を許可する。
// ============================================================================
// ★ [v36-BUG1] フラグを2つに分離する。
//   __wantAudio    : ユーザーが「音を出したい」意思表示をしたか(ジェスチャ発生)。
//   __audioUnlocked: 実際に unMute()/iframe差し替えが成立したか(確定)。
//   v35は両者を1つの __audioUnlocked で兼用していたため、プレイヤーAPIが
//   まだ使えない起動直後にスライダーを触ると、applyUnmuteFromSlider() が失敗(false)
//   なのに __audioUnlocked だけ true になり「アンロック済みのつもりで実際はミュート」
//   状態に固まっていた(=最初の動画だけ音量が効かない)。
//   → 意思(__wantAudio)が立ったら、プレイヤーが ready 次第アンミュートを再適用する。
//     一度でもユーザー操作があればブラウザの sticky activation により遅延 unMute も
//     許可されるため、これで最初の動画にも確実に音が戻る。
var __audioUnlocked = false;
var __wantAudio = false;

function applyUnmuteFromSlider() {
  __wantAudio = true; // 呼ばれた時点でユーザーは音を出したい(必ずジェスチャ内から呼ぶ)
  var el = document.getElementById("ytBgVolume");
  var v = el ? (parseInt(el.value, 10) || 0) : 0;
  var p = ytBgPlayer;
  // YT.Player(API)経由
  if (p && typeof p.unMute === 'function') {
    try {
      // ★ スライダー値が0(OFF)のときは強制的に音を出さずミュート維持。
      //   v>0 のときだけアンミュートし、その値で再生する。
      if (v > 0) {
        p.unMute();
        p.setVolume(v);
        __audioUnlocked = true; // ★ 実際にアンミュート成立したときだけ確定
      } else {
        p.setVolume(0);
        p.mute();
      }
      return true;
    } catch (e) { /* fallthrough to iframe */ }
  }
  // iframe(Shorts/Facebook/GDrive)経由: mute=1 で読み込んだ場合は
  // mute無しのsrcに差し替えて音声を復帰させる(ユーザージェスチャ内なので許可される)
  //   ★ スライダーが0(OFF)のときはミュートのまま維持する。
  var iframe = document.getElementById('yt-bg-embed-iframe');
  if (v > 0 && iframe && iframe.src && iframe.src.indexOf('mute=1') !== -1) {
    try {
      iframe.src = iframe.src.replace(/([?&])mute=1/i, '$1mute=0');
      __audioUnlocked = true;
      return true;
    } catch (e2) {}
  }
  // ★ ここに来た = まだ成立せず(プレイヤー未ready等)。__audioUnlocked は立てない。
  //   意思(__wantAudio)は立っているので、ready後に syncVolumeFromSlider() が再適用する。
  return false;
}

// 最初のユーザージェスチャで音声をアンロックする(一度だけ)
function bindAudioUnlockOnce() {
  if (window.__audioUnlockBound) return;
  window.__audioUnlockBound = true;
  function unlock() {
    // ★ [v36-BUG1] ジェスチャが来た時点で必ず「音を出したい意思」を記録する。
    //   この時点でプレイヤーAPIが未readyでも、ready後に syncVolumeFromSlider() が
    //   __wantAudio を見てアンミュートを再適用する(sticky activationで遅延unMute可)。
    __wantAudio = true;
    if (__audioUnlocked) { detach(); return; }
    // 今この場(ジェスチャ内)でも一度試す。成立すれば確定&解除。
    applyUnmuteFromSlider();           // 成功時に __audioUnlocked を立てる
    syncVolumeFromSlider();            // 未readyでもリトライで後追い適用
    if (__audioUnlocked) {
      detach();
    }
    // ★ 未成立(まだ再生前/未ready)の場合は detach せず、次のジェスチャ・ready後に再適用。
  }
  function detach() {
    document.removeEventListener('pointerdown', unlock, true);
    document.removeEventListener('click', unlock, true);
    document.removeEventListener('touchstart', unlock, true);
    document.removeEventListener('keydown', unlock, true);
  }
  document.addEventListener('pointerdown', unlock, true);
  document.addEventListener('click', unlock, true);
  document.addEventListener('touchstart', unlock, true);
  document.addEventListener('keydown', unlock, true);
}

function updateYtTransportUi() {
  var pauseBtn = document.getElementById("ytBgPauseToggle");
  var playBtn  = document.getElementById("ytBgPlayBtn");
  var stopBtn  = document.getElementById("ytBgStopBtn");
  var statusLabel = document.getElementById("ytBgStatusLabel");
  var loopBtn  = document.getElementById("ytBgLoopToggle");
  var p = ytBgPlayer;
  var YT = window.YT;
  var playing = false;
  if (YT && p && p.getPlayerState) {
    try {
      var st = p.getPlayerState();
      playing = st === YT.PlayerState.PLAYING || st === YT.PlayerState.BUFFERING;
    } catch(e) {}
  } else {
    // ★ [v11-BUG1] iframe再生中の状態判定
    var iframe = document.getElementById('yt-bg-embed-iframe');
    if (iframe) playing = !!(iframe.src && iframe.src !== 'about:blank');
  }
  if (playBtn) playBtn.setAttribute("aria-pressed", playing ? "true" : "false");
  if (stopBtn) stopBtn.setAttribute("aria-pressed", playing ? "false" : "true");
  if (statusLabel) statusLabel.textContent = playing ? "Play Now" : "Stop Now";
  if (loopBtn) {
    loopBtn.textContent = ytBgLoop ? "Loop ON" : "Loop OFF";
    loopBtn.setAttribute("aria-pressed", ytBgLoop ? "true" : "false");
  }
}

function destroyYtBgPlayer() {
  ytSearchFetchToken++;
  __iframeMode = false;
  __nowPlayingToken++;
  try {
    if (ytBgPlayer && ytBgPlayer.destroy) ytBgPlayer.destroy();
  } catch (e) {}
  ytBgPlayer = null;
}

// ------------------------------------------------------------------
// URL解決エンジン + スキップエンジン
// ------------------------------------------------------------------

function isYouTubeUrl(url) {
  return /(?:(?:www\.|m\.)?youtube\.com|(?:m\.)?youtu\.be)/i.test(url);
}
function isDigitalConcertHallUrl(url) {
  return /(^https?:\/\/)?(?:www\.)?digitalconcerthall\.com\//i.test(String(url || ''));
}
// ★ [v13-BUG5] 「再生可能な動画URL」判定
//   YouTube / Facebook / Google Drive / Vimeo / niconico / TikTok のいずれか。
//   これ以外（ショップ等のホームページ・www.google.com/search 等）は
//   ページ内の無関係な動画を拾って再生しないよう「非再生URL(=リンク)」扱いにする。
// ★ [v15-BUG6] youtube.com/results?search_query=... (検索結果ページ) は
//   動画IDを持たないため jina.ai でスクレイプしても再生不能になるBUGを修正。
//   /results を含む YouTube URL は「非再生URL(=リンク)」扱いにし、
//   switchSeries の window.location.assign() でブラウザ直接遷移させる。
function isPlayableVideoUrl(url) {
  if (!url) return false;
  // youtube.com/results (検索結果ページ) は再生不可として除外
  if (/(?:www\.|m\.)?youtube\.com\/results/i.test(url)) return false;
  // youtube.com/results に sp= パラメータ付きも除外 (例: youtube.com/results?sp=mAEA&...)
  if (/(?:www\.|m\.)?youtube\.com\/[^/]*\?[^#]*search_query=/i.test(url)) return false;
  return /(?:(?:www\.|m\.)?youtube\.com|(?:m\.)?youtu\.be|facebook\.com|fb\.watch|drive\.google\.com|vimeo\.com|nicovideo\.jp|tiktok\.com)/i.test(url);
}

// ★ [v31] 仕様: URL欄には「YouTube URL(固定動画)」と「検索ワード」の両方を入れられる。
//   http(s) で始まらないエントリは検索ワードとみなし YouTube検索URL に変換する。
function looksLikeHttpUrl(s) {
  return /^https?:\/\//i.test(String(s || '').trim());
}
function buildYtSearchUrl(query) {
  return 'https://www.youtube.com/results?search_query=' + encodeURIComponent(String(query || '').trim());
}
function normalizeSeriesEntry(entry) {
  var e = String(entry || '').trim();
  if (!e) return '';
  if (looksLikeHttpUrl(e)) return e;     // URL(固定動画 or 既存の検索結果URL)はそのまま
  return buildYtSearchUrl(e);            // 検索ワード → YouTube検索URL に変換
}
// ★ [v31] 仕様: シリーズの再生対象URL一覧を取得する。
//   ・URL欄のエントリ(URL or 検索ワード)を正規化
//   ・URLが1本も無く label(タイトル)がある場合は label でYouTube検索する
function getSeriesEntries(series) {
  if (!series) return [];
  var raw = (series.urls || []);
  var out = [];
  for (var i = 0; i < raw.length; i++) {
    var n = normalizeSeriesEntry(raw[i]);
    if (n) out.push(n);
  }
  if (!out.length && series.label && String(series.label).trim()) {
    out.push(buildYtSearchUrl(series.label));
  }
  return out;
}

function collectYouTubeIds(text) {
  var ids = [], seen = {};
  var patterns = [
    /(?:m\.)?youtu\.be\/([a-zA-Z0-9_-]{11})/g,
    /[?&]v=([a-zA-Z0-9_-]{11})/g,
    /\/embed\/([a-zA-Z0-9_-]{11})/g,
    /\/v\/([a-zA-Z0-9_-]{11})/g,
    /\/shorts\/([a-zA-Z0-9_-]{11})/g,
    /m\.youtube\.com\/watch[^"'\s<>]*[?&]v=([a-zA-Z0-9_-]{11})/g
  ];
  for (var pi = 0; pi < patterns.length; pi++) {
    var m, re = patterns[pi];
    while ((m = re.exec(text)) !== null) {
      var id = m[1];
      if (!seen[id] && !YT_SAMPLE_VIDEO_IDS[id]) { seen[id] = 1; ids.push(id); }
    }
  }
  return ids;
}

// ★ [v29-BUG] YouTube検索結果ページ専用のID抽出。
//   collectYouTubeIds() はパターン優先順(youtu.be→?v=→embed...)で並ぶため
//   検索結果の関連度順が崩れ、さらに「おすすめ」「Shorts棚」「広告」など
//   検索クエリと無関係な動画IDまで拾ってしまう。
//   この関数は watch?v= / youtu.be / shorts / embed の「実際の動画リンク」だけを
//   ページ内の出現順(=検索結果の上位順)のまま重複排除して返す。
function collectSearchResultIds(text) {
  var ids = [], seen = {};
  // ★ [v30] jina.ai はリンクを host 無し/相対(/watch?v=ID 等)で出力する事があるため
  //   ホスト名に依存せず watch?v= / youtu.be / shorts / embed の実リンクを
  //   ドキュメント出現順(=検索結果の上位順)で抽出する。
  //   bare な「&v=」(プレイリスト/関連動画パラメータ等)は拾わず watch?v= に限定し、
  //   無関係動画の混入を抑える。
  var re = /(?:watch\?(?:[^"'\s<>]*&)?v=|youtu\.be\/|\/shorts\/|\/embed\/)([a-zA-Z0-9_-]{11})/g;
  var m;
  while ((m = re.exec(text)) !== null) {
    var id = m[1];
    if (id && !seen[id] && !YT_SAMPLE_VIDEO_IDS[id]) { seen[id] = 1; ids.push(id); }
  }
  return ids;
}

// ★ [v37-BUG / v38] YouTube検索結果(DD67000等)で「他の動画が再生される」BUGの修正。
//   collectSearchResultIds() は検索結果ページ内の watch?v=/youtu.be/shorts/embed を
//   出現順で全部拾うため、検索クエリと無関係な「おすすめ動画・Shorts棚・広告・
//   サイドバー候補」のIDまで混入し、その上位2本が再生されていた。
//   検索ワードのトークンに「関連する動画ID」だけを出現順(=関連度順)で残す。
//   jina.ai の出力形式差に強くするため2段で判定する:
//     Pass A: markdown リンク [タイトル](URL) のリンクテキスト(=タイトル)で判定(最も正確)
//     Pass B: Aが0件のとき、各動画リンクの近傍テキストにトークンが出るかで判定
//             (jinaがタイトルをリンクテキストにしない形式へのフォールバック)
//   ・query が空 or トークン無し → 従来どおり全件(出現順)を返す
//   ・A・Bとも0件             → 呼び出し側で collectSearchResultIds にフォールバック
// ★ [v39-BUG] 「JBL DD67000」のように検索ワードに区切り文字が無くても、実際の動画
//   タイトル側が「DD-67000」のようにハイフン/スペース入りの型番表記になっている場合、
//   単純な部分一致では一致せず関連動画0件→無関係動画への全件フォールバックが発生して
//   いた。ハイフン・アンダースコア・空白を除去してから比較することで、区切り文字の
//   有無に関わらず型番が一致するようにする(例: "DD67000" と "DD-67000" は一致)。
function stripSeparators(s) {
  return String(s || '').replace(/[\s　_-]+/g, '');
}

function collectRelevantSearchIds(text, query) {
  var toks = searchQueryTokens(query);
  if (!toks.length) return collectSearchResultIds(text);  // 検索ワード不明時は従来動作
  var lowToks = [];
  for (var ti = 0; ti < toks.length; ti++) lowToks.push(stripSeparators(String(toks[ti]).toLowerCase()));
  var t = String(text || '');
  var idRe = /(?:watch\?(?:[^&]*&)?v=|youtu\.be\/|\/shorts\/|\/embed\/)([a-zA-Z0-9_-]{11})/;
  function hasTok(s) {
    var ls = stripSeparators(String(s).toLowerCase());
    for (var k = 0; k < lowToks.length; k++) { if (ls.indexOf(lowToks[k]) !== -1) return true; }
    return false;
  }

  // ---- Pass A: markdown リンクテキスト(タイトル)で関連判定 ----
  //   通常 : [JBL DD67000 試聴レビュー](https://www.youtube.com/watch?v=ID)
  //   サムネ: [![alt(=タイトル)](thumb.jpg)](.../watch?v=ID)
  var idsA = [], seenA = {};
  var linkRe = /\[([^\]]*(?:\[[^\]]*\][^\]]*)*)\]\(([^)\s]+)[^)]*\)/g;
  var m;
  while ((m = linkRe.exec(t)) !== null) {
    var idm = (m[2] || '').match(idRe);
    if (!idm) continue;
    var idA = idm[1];
    if (!idA || seenA[idA] || YT_SAMPLE_VIDEO_IDS[idA]) continue;
    // リンクテキスト内の画像構文 ![alt](src) は alt(=タイトル)だけ残す
    var title = (m[1] || '').replace(/!\[([^\]]*)\]\([^)]*\)/g, '$1');
    if (hasTok(title)) { seenA[idA] = 1; idsA.push(idA); }  // 最初の関連出現のみ採用
  }
  if (idsA.length) return idsA;

  // ---- Pass B: 近傍テキストで関連判定(タイトルがリンクテキストでない形式向け) ----
  //   見出し型レイアウトではタイトルはリンクの直前に出る。後方を見ると「次の結果の
  //   タイトル」を誤検出するため前方のみ参照する(タイトルがリンク後に来るサムネ型は
  //   Pass A のリンクテキスト解析側で既に拾える)。
  var low = t.toLowerCase();
  var idsB = [], seenB = {};
  var WIN_BEFORE = 120;
  var reB = /(?:watch\?(?:[^"'\s<>]*&)?v=|youtu\.be\/|\/shorts\/|\/embed\/)([a-zA-Z0-9_-]{11})/g;
  var mb;
  while ((mb = reB.exec(t)) !== null) {
    var idB = mb[1];
    if (!idB || seenB[idB] || YT_SAMPLE_VIDEO_IDS[idB]) continue;
    var pos = mb.index;
    var ws = pos - WIN_BEFORE; if (ws < 0) ws = 0;
    if (hasTok(low.slice(ws, pos))) { seenB[idB] = 1; idsB.push(idB); }
  }
  return idsB;  // 0件なら呼び出し側が collectSearchResultIds にフォールバック
}

function extractYouTubeId(url) {
  if (!url) return null;
  url = String(url).trim();
  if (/^[a-zA-Z0-9_-]{11}$/.test(url)) return url;
  var m;
  m = url.match(/(?:m\.)?youtu\.be\/([a-zA-Z0-9_-]{11})/);
  if (m) return m[1];
  m = url.match(/(?:v=|\/embed\/|\/v\/|\/shorts\/)([a-zA-Z0-9_-]{11})/);
  if (m) return m[1];
  return null;
}

// ★ URLから再生開始秒数を取得 (t=552s / t=552 / t=9m12s / t=1h2m3s に対応)
function extractYouTubeStartSeconds(url) {
  if (!url) return 0;
  // t=1h2m3s / t=9m12s / t=552s / t=552 の全パターンに対応
  var m = String(url).match(/[?&]t=(?:(\d+)h)?(?:(\d+)m)?(\d+)s?(?:&|$|#)/);
  if (!m) {
    // &t= が末尾の場合 (&t=552 など & の後ろが無いケース)
    m = String(url).match(/[?&]t=(?:(\d+)h)?(?:(\d+)m)?(\d+)s?$/);
  }
  if (!m) return 0;
  var h = parseInt(m[1] || '0', 10);
  var min = parseInt(m[2] || '0', 10);
  var sec = parseInt(m[3] || '0', 10);
  var total = h * 3600 + min * 60 + sec;
  return total > 0 ? total : 0;
}

function isYouTubeSearchUrl(url) {
  return /(?:www\.|m\.)?youtube\.com\/results/i.test(url)
      || /(?:www\.|m\.)?youtube\.com\/[^/]*\?[^#]*search_query=/i.test(url);
}

function fetchAndCollect(url, cb) {
  if (!url || !url.trim()) { cb(null); return; }
  url = url.trim();
  if (isDigitalConcertHallUrl(url)) {
    // ★ [仕様変更] Digital Concert Hall も操作パネルの開閉で扱いを切り替える:
    //     - パネルOPEN中  → 従来どおり DCH ホームページへ画面遷移
    //     - パネルCLOSE中 → 画面遷移せず SKIP して次の動画へ進む
    if (isYtPanelClosed()) { cb({ skip: true }); }
    else { cb({ navigateUrl: url }); }
    return;
  }
  // ★ [v41-BUG / 根本対策] YouTube検索結果URL(youtube.com/results?search_query=...)を
  //   jina.aiでスクレイプして「それらしい1本」を推測再生する方式は、jina.ai側の
  //   ブロック挙動(403→ヘッダー追加で回避→さらに401)に何度も追随する必要があり
  //   根本的に不安定と判明した(2026-07-16)。ユーザー指示により方針転換:
  //   スクレイプ・推測再生はやめ、検索ワード(タイトル)によるYouTube検索結果
  //   ページへの**直接画面遷移**に統一する。これはGoogle検索結果・ホームページ等の
  //   「動画ページでないURL」と全く同じ扱い(下記の共通分岐)であり、
  //   YouTube自身の検索エンジンが返す本物の関連動画を必ず案内できる
  //   (無関係な動画が再生される可能性がそもそも存在しない)。
  //     - パネルCLOSE中 → 画面遷移せず SKIP して次の動画を自動再生
  //     - パネルOPEN中  → 実際のYouTube検索結果ページへ画面遷移
  //   ( DigitalConcertHall だけは上で navigateUrl による画面遷移を常に維持 )
  if (!isPlayableVideoUrl(url)) {
    if (isYtPanelClosed()) { cb({ skip: true }); }
    else { cb({ navigateUrl: url }); }
    return;
  }
  if (isYouTubeUrl(url)) {
    var directId = extractYouTubeId(url);
    if (directId) {
      var startSec = extractYouTubeStartSeconds(url);
      // ★ [BUGFIX] Shorts も通常動画と同じく YT.Player 経路(ytIds)で再生する。
      //   従来は controls:0 制限回避のため bare <iframe> で埋め込んでいたが、
      //   bare iframe には音量API(setVolume)が無く、1曲目がShortsの場合に
      //   「音量調整が効かず一定音量しか出ない」BUGの原因になっていた。
      //   YT.Player は同じ youtube.com/embed/ID を使うため埋め込み可否は同じで、
      //   かつ setVolume で音量を自由に調整できる。
      cb({ ytIds: [directId], fbUrls: [], gdUrls: [], startSeconds: startSec });
      return;
    }
  }
  if (/drive\.google\.com/i.test(url)) {
    var gm = url.match(/\/d\/([a-zA-Z0-9_-]+)/) || url.match(/[?&]id=([a-zA-Z0-9_-]+)/);
    if (gm) { cb({ ytIds: [], fbUrls: [], gdUrls: ['https://drive.google.com/file/d/' + gm[1] + '/preview'] }); return; }
  }
  if (/facebook\.com|fb\.watch/i.test(url)) {
    // jina.ai 経由でページをフェッチし、YouTube ID と Facebook 動画リンクを上から収集
    fetch('https://r.jina.ai/' + url, { credentials: 'omit', mode: 'cors', headers: { 'x-respond-with': 'markdown' } })
      .then(function(r) { if (!r.ok) throw new Error('http'); return r.text(); })
      .then(function(t) {
        var ytIds = collectYouTubeIds(t);
        // Facebook 内のリール・動画・watchリンクを上から順に収集（/reel/含む）
        var fbSeen = {}, fbFound = [];
        var fbAllRe = /https?:\/\/(?:www\.|m\.)?facebook\.com\/(?:reel\/|[^"'\s<>]*\/videos\/|watch[^"'\s<>]*)[^\s"'<>]*/g;
        var fm;
        while ((fm = fbAllRe.exec(t)) !== null) {
          var fu = fm[0].replace(/['">\/\s]+$/, '');
          if (fu && !fbSeen[fu]) { fbSeen[fu] = 1; fbFound.push(fu); }
        }
        // 自分自身のURLも先頭に含める（ページ本体が動画の場合）
        if (!fbSeen[url]) fbFound.unshift(url);
        if (ytIds && ytIds.length) {
          // YouTube IDが見つかれば優先して返す（fbUrls もキュー用に渡す）
          cb({ ytIds: ytIds, fbUrls: fbFound, gdUrls: [], startSeconds: 0 });
        } else if (fbFound.length) {
          cb({ ytIds: [], fbUrls: fbFound, gdUrls: [] });
        } else {
          cb({ ytIds: [], fbUrls: [url], gdUrls: [] });
        }
      })
      .catch(function() {
        // フェッチ失敗時は自分自身を iframe フォールバック
        cb({ ytIds: [], fbUrls: [url], gdUrls: [] });
      });
    return;
  }
  fetch('https://r.jina.ai/' + url, { credentials: 'omit', mode: 'cors', headers: { 'x-respond-with': 'markdown' } })
    .then(function(r) { if (!r.ok) throw new Error('http'); return r.text(); })
    .then(function(t) {
      var fbUrls = [], fbSeen = {};
      var fbRe = /https?:\/\/(?:www\.|m\.)?facebook\.com\/(?:[^"'\s<>]*\/videos\/|watch[^"'\s<>]*)[^\s"'<>]*/g;
      var fm; while ((fm = fbRe.exec(t)) !== null) { var fu = fm[0].replace(/['">\s]+$/,''); if (!fbSeen[fu]){fbSeen[fu]=1;fbUrls.push(fu);} }
      var gdUrls = [], gdSeen = {};
      var gdRe = /https?:\/\/drive\.google\.com\/(?:file\/d\/|open\?id=)([a-zA-Z0-9_-]+)/g;
      var gm2; while ((gm2 = gdRe.exec(t)) !== null) { var ge='https://drive.google.com/file/d/'+gm2[1]+'/preview'; if(!gdSeen[ge]){gdSeen[ge]=1;gdUrls.push(ge);} }
      cb({ ytIds: collectYouTubeIds(t), fbUrls: fbUrls, gdUrls: gdUrls });
    })
    .catch(function() { cb(null); });
}

function injectEmbedIframe(embedUrl, sourceUrl, sourceType) {
  var outer = document.querySelector('.yt-bg-outer');
  if (outer) outer.innerHTML = '<div id="yt-bg-player-host"></div>'
    + '<div id="introTimerBox" style="position:absolute;top:10px;right:10px;background:rgba(0,0,0,.75);color:#fff;padding:6px 12px;border-radius:10px;font-weight:700;font-size:.85rem;z-index:50;display:none;backdrop-filter:blur(6px);border:1px solid rgba(255,255,255,.25);font-variant-numeric:tabular-nums;letter-spacing:.04em">次の動画まで <span id="introTimerValue">60</span>秒</div>'
    + '<div id="introTimerBar" style="position:absolute;left:0;bottom:0;height:3px;width:100%;background:linear-gradient(90deg,#22d3ee,#4ade80);transform-origin:left;z-index:50;display:none"></div>';
  // ★ [BUGFIX] iframe(Shorts/Facebook/GDrive)を埋め込む際、直前のYT.Playerは
  //   上の innerHTML 差し替えで DOM ごと消滅している。しかし ytBgPlayer 変数は
  //   死んだプレイヤーを指したまま残るため、STOPボタンや画面タップの
  //   「if (!p) → iframe を止める」分岐が発火せず p.pauseVideo()(無反応)へ流れ、
  //   2本目以降の Shorts を停止できないBUGの原因になっていた。
  //   → iframe モードに入る時点で必ず破棄して null にし、!p 判定を確実にする。
  try { if (ytBgPlayer && ytBgPlayer.destroy) ytBgPlayer.destroy(); } catch (e) {}
  ytBgPlayer = null;
  var host = document.getElementById('yt-bg-player-host');
  if (!host) return;
  var iframe = document.createElement('iframe');
  iframe.src = embedUrl;
  iframe.id = 'yt-bg-embed-iframe';
  iframe.style.cssText = 'position:absolute;top:50%;left:50%;width:100vw;height:56.25vw;min-height:100vh;min-width:177.77vh;transform:translate(-50%,-50%);border:0;';
  iframe.allow = 'autoplay; fullscreen';
  iframe.allowFullscreen = true;
  host.appendChild(iframe);
  __iframeMode = true;
  // ★ [v20] iframeモード(Shorts/Facebook/GDrive)はストック時間追跡をリセット。
  //   NOW PLAYINGクリック時は currentPlayingUrl(元URL)へそのまま遷移する。
  currentStockVideoId      = '';
  currentStockStartSeconds = 0;
  // ★ [v33] iframeモード(Shorts/Facebook/GDrive等)再生開始 → 自動切り替えタイマーをリスタート
  startAutoSwitchTimer();
  // ★ [v35-BUG1] iframeモードでも最初のユーザー操作で音声をアンロックできるよう待機
  bindAudioUnlockOnce();
  var myToken = ++__nowPlayingToken;
  markBgReady();
  setNowPlayingDisplay('読み込み中...', sourceUrl || embedUrl);
  if (sourceUrl && /youtube\.com|youtu\.be/i.test(sourceUrl)) {
    fetch('https://r.jina.ai/' + sourceUrl, { credentials: 'omit', mode: 'cors', headers: { 'x-respond-with': 'markdown' } })
      .then(function(r) { if (!r.ok) throw new Error('http'); return r.text(); })
      .then(function(t) {
        if (myToken !== __nowPlayingToken) return;
        var title = null, m;
        m = t.match(/<title[^>]*>([^<]{1,200})<\/title>/i);
        if (m) title = m[1].trim().replace(/\s*[-|]\s*YouTube\s*$/i, '').trim();
        if (!title) { m = t.match(/og:title[^>]*content=["']([^"']{1,200})["']/i); if (m) title = m[1].trim(); }
        setNowPlayingDisplay(title || sourceUrl, sourceUrl);
        updateYtTransportUi();
      })
      .catch(function() {
        if (myToken !== __nowPlayingToken) return;
        setNowPlayingDisplay(sourceUrl, sourceUrl);
        updateYtTransportUi();
      });
  } else {
    updateNowPlayingFromPage(sourceUrl || embedUrl, sourceType || 'gdrive');
    updateYtTransportUi();
  }
}

function launchFromCollected(r, sourceUrl) {
  // ★ Shorts 専用: IFrame 直埋め込み
  if (r && r.shortsEmbed) {
    injectEmbedIframe(r.shortsEmbed, sourceUrl || ('https://www.youtube.com/watch?v=' + r.shortsId), 'youtube');
    return;
  }
  if (r && r.ytIds && r.ytIds.length) {
    var ss = (r.ytIds.length === 1) ? (r.startSeconds || 0) : 0;
    instantiateYtBgPlayer(r.ytIds[0], ss);
    updateNowPlaying('youtube', 'https://www.youtube.com/watch?v=' + r.ytIds[0]);
    return;
  }
  if (r && r.fbUrls && r.fbUrls.length) {
    // 複数URLがあれば fbQueueUrls にセットして上から順再生
    fbQueueUrls = r.fbUrls.slice();
    fbQueuePage = 0;
    var u = fbQueueUrls[0];
    injectEmbedIframe(u + (u.indexOf('?') === -1 ? '?' : '&') + 'autoplay=1', sourceUrl || u, 'facebook');
    return;
  }
  if (r && r.gdUrls && r.gdUrls.length) {
    injectEmbedIframe(r.gdUrls[0], sourceUrl || r.gdUrls[0], 'gdrive');
    return;
  }
  instantiateYtBgPlayer(DEFAULT_BG_VIDEO_ID, 0);
  updateNowPlaying('youtube', 'https://www.youtube.com/watch?v=' + DEFAULT_BG_VIDEO_ID);
}

// --- スキップエンジン ---

function getValidUrls() {
  // ★ [v31] URL欄の検索ワード対応 + タイトルのみ→検索 を getSeriesEntries に集約
  return getSeriesEntries(SEARCH_SERIES[currentSeriesIndex]);
}

function prepareHost() {
  // ★ BUG FIX: YouTube プレイヤーが生存している場合は destroy しない
  //   → loadVideoById で差し替えるため DOM 破壊は不要
  //   iframe モード（Facebook/Shorts/GDrive）の場合のみ destroy して再生成する
  if (__iframeMode || !ytBgPlayer) {
    destroyYtBgPlayer();
    var outer = document.querySelector('.yt-bg-outer');
    if (outer) outer.innerHTML = '<div id="yt-bg-player-host"></div>'
      + '<div id="introTimerBox" style="position:absolute;top:10px;right:10px;background:rgba(0,0,0,.75);color:#fff;padding:6px 12px;border-radius:10px;font-weight:700;font-size:.85rem;z-index:50;display:none;backdrop-filter:blur(6px);border:1px solid rgba(255,255,255,.25);font-variant-numeric:tabular-nums;letter-spacing:.04em">次の動画まで <span id="introTimerValue">60</span>秒</div>'
      + '<div id="introTimerBar" style="position:absolute;left:0;bottom:0;height:3px;width:100%;background:linear-gradient(90deg,#22d3ee,#4ade80);transform-origin:left;z-index:50;display:none"></div>';
  } else {
    // YT IFrame API プレイヤー生存中: トークンだけ更新してプレイヤーは保持
    ytSearchFetchToken++;
    __nowPlayingToken++;
  }
}

// ★ [v41] jina.aiスクレイプ(403→401とブロック挙動が変わり続け根本的に不安定と
//   判明)には依存しない。呼び出し側が空配列を受け取った場合、無関係な固定動画
//   (DEFAULT_BG_VIDEO_ID)を再生する代わりに、この関数が返す実際のYouTube検索
//   URL(第2引数 `url`)へ直接画面遷移させること(navigateToNonPlayableUrl参照)。
function fetchSearchResultIds(cb) {
  // ★FIX: 同じシリーズの urls 内に YouTube 検索URLがあればそれを優先利用する
  //        （btn は単なるボタン名で、ユーザの意図した検索クエリと一致しない場合がある）
  var seriesUrls = (SEARCH_SERIES[currentSeriesIndex] && SEARCH_SERIES[currentSeriesIndex].urls) || [];
  var url = '';
  for (var si = seriesUrls.length - 1; si >= 0; si--) {
    var su = seriesUrls[si] && seriesUrls[si].trim();
    if (su && /youtube\.com\/results/i.test(su)) { url = su; break; }
  }
  if (!url) {
    var q = SEARCH_SERIES[currentSeriesIndex].btn;
    url = 'https://www.youtube.com/results?search_query=' + encodeURIComponent(q);
  }
  cb([], url);
}

// ★ [v32] 検索結果の関連性チェック + 一度だけ再検索する機能
//   検索URLから検索ワードを取り出す
function extractSearchQuery(url) {
  var m = String(url || '').match(/[?&]search_query=([^&#]*)/i);
  if (!m) return '';
  try { return decodeURIComponent(m[1].replace(/\+/g, ' ')); }
  catch (e) { return m[1].replace(/\+/g, ' '); }
}
//   検索ワードを意味のあるトークンに分割(全角/半角スペース・+・読点等で区切る)
function searchQueryTokens(q) {
  return String(q || '').split(/[\s\u3000\+,，、]+/).filter(function (t) { return t && t.length >= 2; });
}
//   動画タイトルが検索ワードに関連しているか(トークンを1つでも含めば関連とみなす)
//   タイトル未取得(空)の場合は誤判定を避けるため「関連」とみなす(true)
function isTitleRelevant(title, q) {
  if (!title) return true;
  var toks = searchQueryTokens(q);
  if (!toks.length) return true;
  var lt = stripSeparators(String(title).toLowerCase());
  for (var i = 0; i < toks.length; i++) {
    if (lt.indexOf(stripSeparators(toks[i].toLowerCase())) !== -1) return true;
  }
  return false;
}
//   検索動画の再生開始後にタイトルを取得し、無関係なら一度だけ再検索する監視を開始
function beginSearchRelevanceWatch(query) {
  __searchQuery = query || '';
  if (__searchRelevTimer) { clearTimeout(__searchRelevTimer); __searchRelevTimer = null; }
  if (!__searchQuery) return;
  var watchToken = ytSearchFetchToken;
  var attempts = 0;
  function check() {
    if (watchToken !== ytSearchFetchToken) return; // 別の再生に切り替わった
    attempts++;
    var p = ytBgPlayer;
    var title = '';
    try { if (p && p.getVideoData) title = (p.getVideoData().title || ''); } catch (e) {}
    if (!title && attempts < 4) { __searchRelevTimer = setTimeout(check, 1500); return; }
    var relevant = isTitleRelevant(title, __searchQuery);
    if (!relevant && !__searchRecheckUsed) {
      __searchRecheckUsed = true;
      redoSearchOnce(__searchQuery);
    }
  }
  __searchRelevTimer = setTimeout(check, 2500);
}
//   最新の検索結果で一度だけ再検索し、最上位(最も関連性の高い)動画を再生する
function redoSearchOnce(query) {
  var url = buildYtSearchUrl(query) + '&__fresh=' + Date.now(); // jina.aiキャッシュ回避
  prepareHost();
  var myToken = ++ytSearchFetchToken;
  var prevVid = currentStockVideoId;
  fetchAndCollect(url, function (r) {
    if (myToken !== ytSearchFetchToken) return;
    if (r && r.ytIds && r.ytIds.length) {
      // 最上位=最も関連性が高い。直前の無関係動画と同一なら次の候補にずらす。
      var vid = r.ytIds[0];
      for (var i = 0; i < r.ytIds.length; i++) {
        if (r.ytIds[i] !== prevVid) { vid = r.ytIds[i]; break; }
      }
      // 再検索後は __srq を解除し、これ以上の再チェックは行わない(once)
      __srqIds = []; __srqPlayCount = 0; __srqOnDone = null;
      instantiateYtBgPlayer(vid, 0);
      updateNowPlaying('youtube', 'https://www.youtube.com/watch?v=' + vid);
      setTimeout(function () { syncVolumeFromSlider(); }, 300);
    }
  });
}

// ★ [v15] 背景再生 or 外部遷移を切り替えるヘルパー
// ytBgPlayInBackground=true → 通常の背景再生 (instantiateYtBgPlayer)
// ytBgPlayInBackground=false → YouTube等に画面遷移して再生、終了後に戻る
function launchVideoOrNavigate(vid, startSeconds, platform, directUrl) {
  if (ytBgPlayInBackground) {
    // 通常背景再生
    instantiateYtBgPlayer(vid, startSeconds || 0);
    if (platform === 'youtube') {
      updateNowPlaying('youtube', 'https://www.youtube.com/watch?v=' + vid);
    }
    return;
  }
  // ★ 非背景モード: 外部ページへ遷移して再生
  // ブラウザの「戻る」で戻ってきた時に pageshow で検知 → 次の動画へ自動遷移
  var targetUrl = directUrl || ('https://www.youtube.com/watch?v=' + encodeURIComponent(vid));
  try { sessionStorage.setItem('__ytReturnMode', '1'); } catch(e){}
  window.location.assign(targetUrl);
}

function playAtUrlIndex(idx, dir) {
  prepareHost();
  ytBgFallbackUsed = false;
  var myToken = ++ytSearchFetchToken;
  var validUrls = getValidUrls();
  currentUrlIndex = idx;

  if (idx >= 0 && idx < validUrls.length) {
    var url = validUrls[idx];
    searchResultIds = []; searchResultPage = 0;
    fetchAndCollect(url, function(r) {
      if (myToken !== ytSearchFetchToken) return;
      // ★ DigitalConcertHall 等: 画面遷移を維持
      if (r && r.navigateUrl) {
        navigateToNonPlayableUrl(r.navigateUrl);
        return;
      }
      // ★ [仕様変更] Google検索結果・ホームページ等: 画面遷移せずSKIPして次URLへ
      if (r && r.skip) {
        if (++__skipChainCount > __SKIP_CHAIN_MAX) {
          __skipChainCount = 0;
          launchVideoOrNavigate(DEFAULT_BG_VIDEO_ID, 0, 'youtube', null);
          return;
        }
        var skNextIdx = idx + 1;
        if (skNextIdx < validUrls.length) {
          playAtUrlIndex(skNextIdx, 'next');
        } else if (validUrls.length > 1) {
          playAtUrlIndex(0, 'next');
        } else {
          launchVideoOrNavigate(DEFAULT_BG_VIDEO_ID, 0, 'youtube', null);
        }
        return;
      }
      // ★ Shorts 専用: IFrame 直埋め込み
      if (r && r.shortsEmbed) {
        injectEmbedIframe(r.shortsEmbed, 'https://www.youtube.com/watch?v=' + r.shortsId, 'youtube');
        return;
      }
      if (r && r.ytIds && r.ytIds.length) {
        if (/youtube\.com\/results/i.test(url)) {
          // ★ [v29-BUG] 検索結果は「関連度順の上位2本」を順番に再生し、完了後は次URLへ
          //   (旧 v26 のランダム2本選択は無関係動画を引くため廃止)
          var picked2 = r.ytIds.slice(0, 2);
          var firstId2 = picked2[0];
          // 2本目と完了後コールバックをセット
          var capturedIdx = idx;
          var capturedValidUrls = validUrls.slice();
          __srqIds       = picked2.slice(1);
          __srqPlayCount = 0;
          __srqOnDone    = function() {
            // 次のURLへ進む(なければ循環)
            var nextIdx2 = capturedIdx + 1;
            if (nextIdx2 < capturedValidUrls.length) {
              playAtUrlIndex(nextIdx2, 'next');
            } else {
              // 全URL消化 → 先頭に循環
              playAtUrlIndex(0, 'next');
            }
          };
          launchVideoOrNavigate(firstId2, 0, 'youtube', null);
          // ★ [v32] 新しい検索を開始 → 再検索フラグをリセットし関連性チェック開始
          __searchRecheckUsed = false;
          beginSearchRelevanceWatch(extractSearchQuery(url));
        } else {
          // 直接URLなら startSeconds を引き継ぐ
          var ss = (r.ytIds.length === 1) ? (r.startSeconds || 0) : 0;
          launchVideoOrNavigate(r.ytIds[0], ss, 'youtube', url);
        }
      } else if (r && (r.fbUrls && r.fbUrls.length || r.gdUrls && r.gdUrls.length)) {
        launchFromCollected(r, url);
      } else {
        // ★ BUG FIX: jina.ai フェッチ失敗(403等)
        // Facebook/fb.watch URL なら直接 iframe で再生（フォールバック）
        if (/facebook\.com|fb\.watch/i.test(url)) {
          fbQueueUrls = [url];
          fbQueuePage = 0;
          injectEmbedIframe(url + (url.indexOf('?') === -1 ? '?' : '&') + 'autoplay=1', url, 'facebook');
        } else {
          // それ以外は同シリーズの次URLへスキップ
          var nextIdx = idx + 1;
          if (nextIdx < validUrls.length) {
            playAtUrlIndex(nextIdx, 'next');
          } else {
            // 全URL試し終わり → urls[0] に循環
            if (validUrls.length > 1) {
              playAtUrlIndex(0, 'next');
            } else {
              launchVideoOrNavigate(DEFAULT_BG_VIDEO_ID, 0, 'youtube', null);
            }
          }
        }
      }
    });
  } else {
    if (searchResultIds.length === 0) {
      fetchSearchResultIds(function(ids, searchUrl) {
        if (myToken !== ytSearchFetchToken) return;
        // ★ [v41] jina.aiスクレイプは廃止したため ids は常に空。無関係な固定動画
        //   (DEFAULT_BG_VIDEO_ID)を再生する代わりに、実際のYouTube検索結果
        //   ページへ画面遷移する(パネルCLOSE中はSKIP扱いで何もしない)。
        if (!ids || !ids.length) {
          if (!isYtPanelClosed()) { navigateToNonPlayableUrl(searchUrl); }
          return;
        }
        searchResultIds = ids.slice();
        prepareRandomSearchPool(searchResultIds);
        var vid = getNextRandomSearchId();
        if (vid) { launchVideoOrNavigate(vid, 0, 'youtube', null); }
        else if (!isYtPanelClosed()) { navigateToNonPlayableUrl(searchUrl); }
      });
    } else {
      searchResultPage = dir === 'prev'
        ? Math.max(0, searchResultPage - 1)
        : Math.min(searchResultIds.length - 1, searchResultPage + 1);
      if (dir === 'next' && searchResultPage >= searchResultIds.length - 1) {
        fetchSearchResultIds(function(ids, searchUrl) {
          if (myToken !== ytSearchFetchToken) return;
          // ★FIX: 既存IDに含まれない「本当に新しい」IDだけ追加し、その先頭から再生
          //        新IDが無ければ wrap-around して別の動画を確実に再生する
          var seen = {};
          for (var si2 = 0; si2 < searchResultIds.length; si2++) seen[searchResultIds[si2]] = 1;
          var newOnes = [];
          if (ids && ids.length) {
            for (var ni = 0; ni < ids.length; ni++) {
              if (!seen[ids[ni]]) { newOnes.push(ids[ni]); seen[ids[ni]] = 1; }
            }
          }
          if (newOnes.length > 0) {
            searchResultPage = searchResultIds.length;
            searchResultIds = searchResultIds.concat(newOnes);
          } else if (searchResultIds.length > 1) {
            // 新しい動画が見つからなかった → 既存リストの先頭に巻き戻して別動画を再生
            searchResultPage = 0;
          }
          var vid = searchResultIds[searchResultPage];
          if (vid) { launchVideoOrNavigate(vid, 0, 'youtube', null); }
          else if (!isYtPanelClosed()) { navigateToNonPlayableUrl(searchUrl); }
        });
      } else {
        var vid = searchResultIds[searchResultPage];
        if (vid) { launchVideoOrNavigate(vid, 0, 'youtube', null); }
        else if (!isYtPanelClosed()) { navigateToNonPlayableUrl('https://www.youtube.com/results?search_query=' + encodeURIComponent((SEARCH_SERIES[currentSeriesIndex] && SEARCH_SERIES[currentSeriesIndex].btn) || '')); }
      }
    }
  }
  setTimeout(function() { syncVolumeFromSlider(); }, 300);
  setTimeout(function() { syncVolumeFromSlider(); }, 900);
}

var unifiedRandomPool = [];
var unifiedPlayedPool = [];

function prepareUnifiedPool() {
  var all = [];

  // 検索結果ID群があれば最優先
  if (searchResultIds && searchResultIds.length) {
    for (var i = 0; i < searchResultIds.length; i++) {
      all.push({
        type: 'youtube',
        id: searchResultIds[i]
      });
    }
  }

  if (__unifiedPoolPhase === 0) {
    // ★ フェーズ0: 現シリーズ内のURLだけ
    var urls = getValidUrls();
    for (var j = 0; j < urls.length; j++) {
      all.push({
        type: 'url',
        url: urls[j],
        startSeconds: extractYouTubeStartSeconds(urls[j])
      });
    }
  } else {
    // ★ フェーズ1: 現シリーズ消化済み → 全シリーズ横断
    for (var s = 0; s < SEARCH_SERIES.length; s++) {
      // 現シリーズはフェーズ0で既に再生済みなのでスキップ
      if (s === currentSeriesIndex) continue;
      var sUrls = (SEARCH_SERIES[s] && SEARCH_SERIES[s].urls) || [];
      for (var k = 0; k < sUrls.length; k++) {
        var u = sUrls[k] && sUrls[k].trim();
        if (u) {
          all.push({
            type: 'url',
            url: u,
            seriesIndex: s,
            startSeconds: extractYouTubeStartSeconds(u)
          });
        }
      }
    }
    // 現シリーズも含めて再シャッフル (全シリーズ横断ループ用)
    var curUrls = getValidUrls();
    for (var m = 0; m < curUrls.length; m++) {
      all.push({
        type: 'url',
        url: curUrls[m],
        seriesIndex: currentSeriesIndex,
        startSeconds: extractYouTubeStartSeconds(curUrls[m])
      });
    }
  }

  unifiedRandomPool = shuffleArray(all);
  unifiedPlayedPool = [];
}

function getNextUnifiedItem() {
  if (!unifiedRandomPool.length) {
    // ★ プール枯渇時の挙動
    if (__unifiedPoolPhase === 0) {
      // フェーズ0 → フェーズ1 に移行 (現シリーズ全消化 → 全シリーズ横断)
      __unifiedPoolPhase = 1;
      unifiedPlayedPool = [];
      prepareUnifiedPool();
    } else {
      // フェーズ1継続: 全シリーズ横断シャッフルをループ
      unifiedRandomPool = shuffleArray(unifiedPlayedPool);
      unifiedPlayedPool = [];
    }
  }

  if (!unifiedRandomPool.length) return null;

  var item = unifiedRandomPool.shift();
  unifiedPlayedPool.push(item);

  return item;
}

// =====================================================================
// ★ 起動時イントロ再生シーケンス (v2026-06-08)
//   1. The Great Taking (英語)      検索結果からランダム1本 → 1回再生
//   2. グレート・テイキング (日本語) 検索結果からランダム1本 → 1回再生
//   3. Cancer Therapy1 上から2本のみ順番に再生
//   4. Cancer Therapy2 上から2本のみ順番に再生
//   5. 以後: 操作パネルの一番上のシリーズから順番に全シリーズを順次再生
//      (シャッフルなし・SEARCH_SERIES[0]から上→下の順・各シリーズのurls全部)
//   ※ 検索URLは検索結果からランダム1本 / 直接URLはそのまま1本を再生する。
//   ※ Next/Prevボタンやシリーズボタンを押すとイントロは中断され通常動作へ移行。
// =====================================================================
// ★ 起動時再生シーケンス (v2026-06-11-v26)
//   操作パネルの一番上のシリーズから順番に全シリーズを順次再生
//   (シャッフルなし・SEARCH_SERIES[0]から上→下の順・各シリーズのurls全本)
//   ※ 検索URLは検索結果からランダム2本 / 直接URLはそのまま1本を再生する。
//   ※ Next/Prevボタンやシリーズボタンを押すとシーケンスは中断され通常動作へ移行。
// =====================================================================

var introQueue   = [];     // 再生待ちステップ: {type:'search'|'direct', url:'...'}
var introActive  = false;  // イントロ消化中フラグ
var __introStarted = false;

function introStepType(u) {
  return /youtube\.com\/results/i.test(u) ? 'search' : 'direct';
}

function buildIntroQueue() {
  var q = [];
  // 操作パネルの上から順にSEARCH_SERIES全シリーズを順次再生
  // (シャッフルなし・上から順番どおり・各シリーズのurls全本)
  // ★ [v31] getSeriesEntries で URL欄の検索ワード・タイトルのみ検索に対応
  for (var s = 0; s < SEARCH_SERIES.length; s++) {
    var sUrls = getSeriesEntries(SEARCH_SERIES[s]);
    for (var k = 0; k < sUrls.length; k++) {
      var u = sUrls[k] && sUrls[k].trim();
      if (u) q.push({ type: introStepType(u), url: u });
    }
  }
  introQueue = q;
}

function startIntroSequence() {
  if (__introStarted) return;
  __introStarted = true;
  // ★ [v30] v28/v29 の「最初の1本を頭出し一時停止」機能を撤去。
  //   コールド起動時はユーザー操作が無く、クロスオリジンのYouTube iframe に対する
  //   ブラウザの自動再生ポリシーにより autoplay も親ページからの playVideo() も
  //   ブロックされ、動画が「意図しない一時停止」のまま固まって
  //   画面クリック/PLAYボタンでも復帰できなくなっていた。
  //   → 最初の1本も通常どおり autoplay で再生する(v27以前の挙動に復帰)。
  buildIntroQueue();
  if (!introQueue.length) {
    // フォールバック: 従来通り SEARCH_SERIES[0] を再生
    currentSeriesIndex = 0;
    currentSeriesUrls  = SEARCH_SERIES[0].urls;
    currentUrlIndex    = 0;
    playAtUrlIndex(0, 'next');
    return;
  }
  introActive = true;
  advanceIntro();
}

// イントロ全消化後: SEARCH_SERIES[0]から上→下の順に順次再生(シャッフルなし)
function finishIntroToUnified() {
  introActive = false;
  searchResultIds = [];
  searchResultPage = 0;
  __srqIds = []; __srqPlayCount = 0; __srqOnDone = null;  // ★ [v26]
  // ★ シャッフルなし: 操作パネル一番上のシリーズから順次再生
  currentSeriesIndex = 0;
  currentSeriesUrls  = SEARCH_SERIES[0].urls;
  currentUrlIndex    = 0;
  __unifiedPoolPhase = 0;
  unifiedRandomPool  = [];
  unifiedPlayedPool  = [];
  playAtUrlIndex(0, 'next');
}

function advanceIntro() {
  if (!introActive) { skipToNext(); return; }
  if (!introQueue.length) { finishIntroToUnified(); return; }
  __srqIds = []; __srqPlayCount = 0; __srqOnDone = null;  // ★ [v26] 前ステップの残りをクリア
  var step = introQueue.shift();
  playIntroStep(step);
}

function playIntroStep(step) {
  prepareHost();
  var myToken = ++ytSearchFetchToken;
  fetchAndCollect(step.url, function(r) {
    if (myToken !== ytSearchFetchToken) return;
    // ★ DigitalConcertHall 等: 画面遷移を維持
    if (r && r.navigateUrl) {
      navigateToNonPlayableUrl(r.navigateUrl);
      return;
    }
    // ★ [仕様変更] Google検索結果・ホームページ等: 画面遷移せずSKIPして次イントロステップへ
    if (r && r.skip) {
      if (++__skipChainCount > __SKIP_CHAIN_MAX) {
        __skipChainCount = 0;
        instantiateYtBgPlayer(DEFAULT_BG_VIDEO_ID, 0);
        updateNowPlaying('youtube', 'https://www.youtube.com/watch?v=' + DEFAULT_BG_VIDEO_ID);
        return;
      }
      advanceIntro();
      return;
    }
    // ★ Shorts 専用: IFrame 直埋め込み
    if (r && r.shortsEmbed) {
      injectEmbedIframe(r.shortsEmbed, 'https://www.youtube.com/watch?v=' + r.shortsId, 'youtube');
      setTimeout(function() { syncVolumeFromSlider(); }, 300);
      return;
    }
    if (r && r.ytIds && r.ytIds.length) {
      var vid, ss = 0;
      if (step.type === 'search') {
        // ★ [v29-BUG] 検索結果は「関連度順の上位2本」を順番に再生する。
        //   旧 v26 はプール全体からランダム2本を選んでいたため、抽出に紛れた
        //   おすすめ/Shorts棚など無関係な動画を引いてしまうBUGがあった。
        //   r.ytIds は collectSearchResultIds() により検索結果の出現順なので、
        //   先頭から2本(1本しか無ければ1本)を取れば最も関連性の高い動画になる。
        //   1本目を即再生し、__srqIds/__srqPlayCount/__srqOnDoneをセット。
        //   2本目以降はskipToNextが消化し、完了後advanceIntro()で次ステップへ。
        var picked = r.ytIds.slice(0, 2);
        vid = picked[0];
        // __srqに残り(2本目)と完了後コールバックをセット
        __srqIds       = picked.slice(1);  // 残り0〜1本
        __srqPlayCount = 0;
        __srqOnDone    = function() { advanceIntro(); };
      } else {
        // 直接URL: 1本だけ。startSeconds(t=...)があれば引き継ぐ
        vid = r.ytIds[0];
        ss = (r.ytIds.length === 1) ? (r.startSeconds || 0) : 0;
      }
      instantiateYtBgPlayer(vid, ss);
      updateNowPlaying('youtube', 'https://www.youtube.com/watch?v=' + vid);
      // ★ [v32] 検索ステップなら関連性チェックを開始(無関係なら一度だけ再検索)
      if (step.type === 'search') {
        __searchRecheckUsed = false;
        beginSearchRelevanceWatch(extractSearchQuery(step.url));
      } else {
        __searchQuery = '';
      }
    } else if (r && (r.fbUrls && r.fbUrls.length || r.gdUrls && r.gdUrls.length)) {
      launchFromCollected(r, step.url);
    } else {
      // 取得失敗 → このステップは飛ばして次のイントロステップへ
      advanceIntro();
      return;
    }
    setTimeout(function() { syncVolumeFromSlider(); }, 300);
  });
}

function skipToNext() {
  // ★ [v26] 検索結果「2本再生」消化中チェック
  //   __srqOnDone がセットされている = 検索URLの2本消化シーケンス進行中
  //   __srqPlayCount < 2 → まだ次の1本を再生する
  //   __srqPlayCount >= 2 → 2本消化完了 → onDoneコールバックで次URLへ
  if (__srqOnDone) {
    if (__srqPlayCount < __srqIds.length) {
      // 次の1本を再生
      var nextId = __srqIds[__srqPlayCount];
      __srqPlayCount++;
      prepareHost();
      instantiateYtBgPlayer(nextId, 0);
      updateNowPlaying('youtube', 'https://www.youtube.com/watch?v=' + nextId);
      // ★ [v32] 2本目の検索動画も関連性チェック(再検索フラグは引き継ぐ=合計1回まで)
      beginSearchRelevanceWatch(__searchQuery);
      setTimeout(function() { syncVolumeFromSlider(); }, 300);
      return;
    } else {
      // 2本消化完了 → 次URLへ進む
      var done = __srqOnDone;
      __srqIds = []; __srqPlayCount = 0; __srqOnDone = null;
      done();
      return;
    }
  }

  // ★ イントロ消化中は Next も advanceIntro 経由 (次のイントロステップへ)
  if (introActive) { advanceIntro(); return; }

  // ★ Facebook キュー再生中は次の Facebook 動画へ
  if (fbQueueUrls.length > 1) {
    fbQueuePage = (fbQueuePage + 1) % fbQueueUrls.length;
    var fbNext = fbQueueUrls[fbQueuePage];
    prepareHost();
    injectEmbedIframe(fbNext + (fbNext.indexOf('?') === -1 ? '?' : '&') + 'autoplay=1', fbNext, 'facebook');
    setTimeout(function() { syncVolumeFromSlider(); }, 300);
    return;
  }

  if (!unifiedRandomPool.length) {
    prepareUnifiedPool();
  }

  var item = getNextUnifiedItem();

  if (!item) {
    prepareHost();
    instantiateYtBgPlayer(DEFAULT_BG_VIDEO_ID, 0);
    return;
  }

  prepareHost();  // ★ YTプレイヤー生存中はトークン更新のみ(loadVideoByIdで差し替え)

  // ★ fetch中フラグ: このトークンが変わったら古いコールバックを無視する
  var mySkipToken = ++ytSearchFetchToken;

  if (item.type === 'youtube') {
    instantiateYtBgPlayer(item.id, item.startSeconds || 0);
    updateNowPlaying(
      'youtube',
      'https://www.youtube.com/watch?v=' + item.id
    );
    setTimeout(function() { syncVolumeFromSlider(); }, 300);
    return;
  }

  // ★ BUG FIX: fetchAndCollect が null を返した場合（jina.ai が youtube/results を 403 ブロック等）
  //   → DEFAULT にフォールバックせず、プール内の次のアイテムを再帰的に試みる
  function tryPlayItem(tryItem, token, retryLeft) {
    if (token !== ytSearchFetchToken) return;
    if (!tryItem) {
      instantiateYtBgPlayer(DEFAULT_BG_VIDEO_ID, 0);
      updateNowPlaying('youtube', 'https://www.youtube.com/watch?v=' + DEFAULT_BG_VIDEO_ID);
      setTimeout(function() { syncVolumeFromSlider(); }, 300);
      return;
    }
    if (tryItem.type === 'youtube') {
      instantiateYtBgPlayer(tryItem.id, tryItem.startSeconds || 0);
      updateNowPlaying('youtube', 'https://www.youtube.com/watch?v=' + tryItem.id);
      setTimeout(function() { syncVolumeFromSlider(); }, 300);
      return;
    }
    fetchAndCollect(tryItem.url, function(r) {
      if (token !== ytSearchFetchToken) return;
      // ★ DigitalConcertHall 等: 画面遷移を維持
      if (r && r.navigateUrl) {
        navigateToNonPlayableUrl(r.navigateUrl);
        return;
      }
      // ★ [仕様変更] Google検索結果・ホームページ等: 画面遷移せずSKIPして次アイテムへ
      if (r && r.skip) {
        if (++__skipChainCount > __SKIP_CHAIN_MAX) {
          __skipChainCount = 0;
          instantiateYtBgPlayer(DEFAULT_BG_VIDEO_ID, 0);
          updateNowPlaying('youtube', 'https://www.youtube.com/watch?v=' + DEFAULT_BG_VIDEO_ID);
          setTimeout(function() { syncVolumeFromSlider(); }, 300);
          return;
        }
        if (retryLeft > 0) {
          tryPlayItem(getNextUnifiedItem(), token, retryLeft - 1);
        } else {
          instantiateYtBgPlayer(DEFAULT_BG_VIDEO_ID, 0);
          updateNowPlaying('youtube', 'https://www.youtube.com/watch?v=' + DEFAULT_BG_VIDEO_ID);
          setTimeout(function() { syncVolumeFromSlider(); }, 300);
        }
        return;
      }
      // ★ Shorts 専用: IFrame 直埋め込み
      if (r && r.shortsEmbed) {
        injectEmbedIframe(r.shortsEmbed, 'https://www.youtube.com/watch?v=' + r.shortsId, 'youtube');
        setTimeout(function() { syncVolumeFromSlider(); }, 300);
        return;
      }
      if (r && r.ytIds && r.ytIds.length) {
        var vid = r.ytIds[Math.floor(Math.random() * r.ytIds.length)];
        var ss = (r.ytIds.length === 1) ? (r.startSeconds || 0) : 0;
        instantiateYtBgPlayer(vid, ss);
        updateNowPlaying('youtube', 'https://www.youtube.com/watch?v=' + vid);
        setTimeout(function() { syncVolumeFromSlider(); }, 300);
        return;
      }
      if (r && (r.fbUrls && r.fbUrls.length || r.gdUrls && r.gdUrls.length)) {
        launchFromCollected(r, tryItem.url);
        setTimeout(function() { syncVolumeFromSlider(); }, 300);
        return;
      }
      // r=null (jina.ai 失敗) でも Facebook URL なら直接 iframe で再生
      if (/facebook\.com|fb\.watch/i.test(tryItem.url)) {
        fbQueueUrls = [tryItem.url];
        fbQueuePage = 0;
        var fbU = tryItem.url;
        injectEmbedIframe(fbU + (fbU.indexOf('?') === -1 ? '?' : '&') + 'autoplay=1', fbU, 'facebook');
        setTimeout(function() { syncVolumeFromSlider(); }, 300);
        return;
      }
      if (retryLeft > 0) {
        var nextItem = getNextUnifiedItem();
        tryPlayItem(nextItem, token, retryLeft - 1);
      } else {
        instantiateYtBgPlayer(DEFAULT_BG_VIDEO_ID, 0);
        updateNowPlaying('youtube', 'https://www.youtube.com/watch?v=' + DEFAULT_BG_VIDEO_ID);
        setTimeout(function() { syncVolumeFromSlider(); }, 300);
      }
    });
  }

  tryPlayItem(item, mySkipToken, 5);
}

function skipToPrev() {
  // ★ イントロ消化中は Prev も次のイントロステップへ (スクリプト再生は前進のみ)
  if (introActive) { advanceIntro(); return; }

  // ★ Facebook キュー再生中は前の Facebook 動画へ
  if (fbQueueUrls.length > 1) {
    fbQueuePage = (fbQueuePage - 1 + fbQueueUrls.length) % fbQueueUrls.length;
    var fbPrev = fbQueueUrls[fbQueuePage];
    prepareHost();
    injectEmbedIframe(fbPrev + (fbPrev.indexOf('?') === -1 ? '?' : '&') + 'autoplay=1', fbPrev, 'facebook');
    setTimeout(function() { syncVolumeFromSlider(); }, 300);
    return;
  }

  if (searchResultIds.length > 0 && searchResultPage > 0) {
    searchResultPage--;
    prepareHost();
    var vid = searchResultIds[searchResultPage];
    instantiateYtBgPlayer(vid);
    updateNowPlaying('youtube', 'https://www.youtube.com/watch?v=' + vid);
    setTimeout(function() { syncVolumeFromSlider(); }, 300);
  } else {
    searchResultIds = []; searchResultPage = 0;
    playAtUrlIndex(Math.max(0, currentUrlIndex - 1), 'prev');
  }
}

function switchSeries(idx, isSameSeries) {
  // ★ BUG FIX 仕様:
  //   - 別シリーズのボタンを押した     → そのシリーズの urls[0] を再生
  //   - 現在のシリーズのボタンを再押下 → 同シリーズの次の urls[n+1] を再生 (末尾なら循環)
  // ユーザの明示的な選択 → onPlayerError のリトライカウンタもリセット
  // ★ シリーズボタン押下でイントロは中断
  introActive = false;
  introQueue = [];
  window.__onErrorRetryCount = 0;
  ytBgFallbackUsed = false;
  var nextUrlIdx = 0;
  if (isSameSeries) {
    var len = (SEARCH_SERIES[idx].urls || []).length;
    nextUrlIdx = (len > 0) ? ((currentUrlIndex + 1) % len) : 0;
  }
  currentSeriesIndex = idx;
  currentSeriesUrls  = SEARCH_SERIES[idx].urls;
  currentUrlIndex    = nextUrlIdx;
  searchResultIds    = [];
  searchResultPage   = 0;
  fbQueueUrls        = [];
  fbQueuePage        = 0;
  __srqIds = []; __srqPlayCount = 0; __srqOnDone = null;  // ★ [v26] 検索2本消化リセット
  resetRandomPools();
  unifiedRandomPool  = [];
  unifiedPlayedPool  = [];
  __unifiedPoolPhase = 0;
  var labelEl = document.getElementById('ytSeriesLabel');
  if (labelEl) labelEl.textContent = 'Youtube ' + SEARCH_SERIES[idx].label;
  var allBtns = document.querySelectorAll('.yt-series-btn');
  for (var k = 0; k < allBtns.length; k++) allBtns[k].setAttribute('aria-pressed', 'false');
  var thisBtns = document.querySelectorAll('.yt-series-btn[data-series="' + idx + '"]');
  for (var k = 0; k < thisBtns.length; k++) thisBtns[k].setAttribute('aria-pressed', 'true');
  // ★ [v24] シリーズボタン押下時は背景で再生する (v21の即遷移を廃止・v20以前の仕様に復帰)
  //   同じシリーズを複数回押すたびに nextUrlIdx が +1 循環するため、
  //   ストックされている全URLを順番に確実に再生できる。
  //   タイトル/URLクリック時に外部遷移するのは setNowPlayingDisplay 側が担当。
  playAtUrlIndex(nextUrlIdx, 'next');
}

function reloadYtBackground() {
  introActive = false; introQueue = [];
  searchResultIds = []; searchResultPage = 0; currentUrlIndex = 0;
  __srqIds = []; __srqPlayCount = 0; __srqOnDone = null;  // ★ [v26]
  playAtUrlIndex(0, 'next');
}

function buildSeriesBtnsEarly() {
  var wrap = document.getElementById('ytSeriesBtns');
  if (!wrap || wrap.dataset.built) return;
  var html = '';
  for (var i = 0; i < SEARCH_SERIES.length; i++) {
    html += '<button type="button" class="yt-bg-mini-btn yt-series-btn" data-series="' + i + '" aria-pressed="' + (i === DEFAULT_SERIES_INDEX ? 'true' : 'false') + '">'
          + '<span class="yt-series-label">' + __trimSeriesLabel(__seriesDisplayLabel(SEARCH_SERIES[i])) + '</span>'
          + '</button>';
  }
  wrap.innerHTML = html;
  wrap.dataset.built = '1';
  wrap.addEventListener('click', function(ev) {
    var btn = ev.target.closest ? ev.target.closest('.yt-series-btn') : null;
    if (!btn) return;
    var sel = window.getSelection ? window.getSelection() : null;
    if (sel && sel.toString().length > 0) return;
    var idx = parseInt(btn.getAttribute('data-series'), 10);
    if (isNaN(idx)) return;
    // ★ BUG FIX: 「同シリーズ再押下」=「直前にユーザがクリックしたのと同じシリーズ」
    //   起動時の currentSeriesIndex=0 との偶然一致を防ぐ
    var isSame = (window.__userClickedSeries === idx);
    console.log('[v9-CLICK] idx=' + idx + ' prev=' + window.__userClickedSeries + ' isSame=' + isSame + ' curUrlIdx=' + currentUrlIndex);
    window.__userClickedSeries = idx;
    switchSeries(idx, isSame);
  }, false);
  wrap.addEventListener('touchstart', function(ev) {
    var btn = ev.target.closest ? ev.target.closest('.yt-series-btn') : null;
    if (!btn) return;
    var label = btn.querySelector('.yt-series-label');
    if (!label) return;
    var timer = setTimeout(function() {
      try {
        var range = document.createRange();
        range.selectNodeContents(label);
        var s = window.getSelection();
        if (s) { s.removeAllRanges(); s.addRange(range); }
      } catch(e) {}
    }, 400);
    btn._lpt = timer;
  }, { passive: true });
  wrap.addEventListener('touchend', function(ev) {
    var btn = ev.target.closest ? ev.target.closest('.yt-series-btn') : null;
    if (btn && btn._lpt) { clearTimeout(btn._lpt); btn._lpt = null; }
  }, { passive: true });
  wrap.addEventListener('touchmove', function(ev) {
    var btn = ev.target.closest ? ev.target.closest('.yt-series-btn') : null;
    if (btn && btn._lpt) { clearTimeout(btn._lpt); btn._lpt = null; }
  }, { passive: true });
}

// =====================================================================
// シリーズ（Youtube再生候補）ボタン タイトル自動フィット機能
// 目的: 縦スマホ・横スマホ・タブレット・PC のいずれの幅でも
//   ・タイトル全文が隠れない（パネル端でクリップされない）
//   ・タイトルが途中で改行しない（1ボタン = 常に1行）
// 方式: 文字の切り捨て（短縮）は一切行わず、全文を表示したまま、
//   行幅に収まらないボタンだけ「フル行化＋フォントサイズ自動縮小」で合わせる。
//   必要なボタンだけ縮め、短いボタンは基準サイズのまま詰めて並べる。
// =====================================================================
var __ytSeriesFitPending = false;
var __ytSeriesFullCache  = null;   // [全文(前後空白トリム済み), ...]

// 前後の半角/全角スペースを除去（手動パディング廃止 → 自動調整へ一本化）
function __trimSeriesLabel(s){
  return String(s == null ? '' : s).replace(/^[\s\u3000]+|[\s\u3000]+$/g, '');
}

function __seriesDisplayLabel(s){
  if (!s) return '';
  return (s.label && s.label.length) ? s.label : s.btn;
}

function __buildOriginalsCache(){
  if (__ytSeriesFullCache) return __ytSeriesFullCache;
  var arr = [];
  for (var i = 0; i < SEARCH_SERIES.length; i++) {
    arr.push(__trimSeriesLabel(__seriesDisplayLabel(SEARCH_SERIES[i])));
  }
  __ytSeriesFullCache = arr;
  return arr;
}

// 全ラベルを常に「全文（トリム済み）」へ復帰させる（短縮はしない）
function __applySeriesShrinkLevel(){
  var wrap = document.getElementById('ytSeriesBtns');
  if (!wrap) return;
  // 旧短縮クラスが残っていれば除去（後方互換）
  wrap.classList.remove('yt-shrink-1','yt-shrink-2','yt-shrink-3');
  var cache = __buildOriginalsCache();
  var labels = wrap.querySelectorAll('.yt-series-label');
  for (var i = 0; i < labels.length; i++){
    var full = cache[i] || '';
    if (labels[i].textContent !== full) labels[i].textContent = full;
    var btn = labels[i].closest ? labels[i].closest('.yt-series-btn') : null;
    if (btn) btn.title = full;   // ホバーで全文確認（縮小時用）
  }
}

// 実フィット処理: 各ボタンの全文ラベルを現在の利用可能幅に収める
function __fitSeriesButtonsNow(){
  var wrap = document.getElementById('ytSeriesBtns');
  if (!wrap) return;
  // まず全文へ復帰し、前回の縮小・フル行指定をリセット
  __applySeriesShrinkLevel();
  var btns = wrap.querySelectorAll('.yt-series-btn');
  if (!btns.length) return;

  var SAFE   = 2;   // 端の余白(px)

  // 一旦すべての上書きを解除して素の状態を作る
  for (var r = 0; r < btns.length; r++){
    btns[r].classList.remove('yt-fit-full','yt-fit-wrap');
    btns[r].style.removeProperty('font-size');
    var lb = btns[r].querySelector('.yt-series-label');
    if (lb) lb.style.removeProperty('font-size');
  }

  // ボタン群が使える行幅（#ytSeriesBtns は flex:1 1 100% で行幅いっぱい）
  var avail = wrap.clientWidth;
  if (!avail || avail < 8){
    var p = wrap.parentNode;
    avail = (p && p.clientWidth) ? p.clientWidth : (window.innerWidth || 360);
  }

  for (var i = 0; i < btns.length; i++){
    var btn = btns[i];
    var label = btn.querySelector('.yt-series-label');
    if (!label) continue;

    // ボタンの水平 padding + border
    var cs = window.getComputedStyle ? window.getComputedStyle(btn) : null;
    var padX = 0;
    if (cs){
      padX = (parseFloat(cs.paddingLeft)  || 0) + (parseFloat(cs.paddingRight)  || 0)
           + (parseFloat(cs.borderLeftWidth) || 0) + (parseFloat(cs.borderRightWidth) || 0);
    }
    // フル行にしたときラベルが使える幅
    var roomFull = avail - padX - SAFE;
    if (roomFull < 1) roomFull = 1;

    // 基準フォントでのラベル本来の幅（nowrap なので1行分の実幅）
    var natural = Math.ceil(label.getBoundingClientRect().width);
    if (!natural) natural = label.scrollWidth || 0;
    if (natural <= 0) continue;

    // 行幅いっぱいでも収まらない長さ → フォントは縮小せず、フル行化して折り返す
    //   （フォントサイズは他のボタンと同じ基準サイズのまま維持する）
    if (natural > roomFull){
      btn.classList.add('yt-fit-full');
      btn.classList.add('yt-fit-wrap');
    }
    // natural <= roomFull のボタンは基準サイズのまま（短いものは詰めて横並び）
  }
}

function autoFitSeriesButtons(){
  if (__ytSeriesFitPending) return;
  __ytSeriesFitPending = true;
  // requestAnimationFrame を 2 回挟んでレイアウト確定を待つ
  var raf = window.requestAnimationFrame || function(cb){ return setTimeout(cb, 16); };
  raf(function(){ raf(function(){
    try { __fitSeriesButtonsNow(); } catch(e){}
    __ytSeriesFitPending = false;
  }); });
}

// リサイズ・回転時に再フィット
(function(){
  var t = null;
  function schedule(){
    if (t) clearTimeout(t);
    t = setTimeout(function(){ t = null; autoFitSeriesButtons(); }, 120);
  }
  window.addEventListener('resize', schedule, { passive: true });
  window.addEventListener('orientationchange', schedule, { passive: true });
  // 初期実行: DOM ready 後と、念のため少し遅延でもう一度
  if (document.readyState === 'loading'){
    document.addEventListener('DOMContentLoaded', function(){ schedule(); setTimeout(schedule, 400); });
  } else {
    schedule();
    setTimeout(schedule, 400);
  }
  // パネルOPEN/CLOSEの状態変化にも追従
  setTimeout(function(){
    var openBtn = document.getElementById('ytPanelOpen');
    if (openBtn){ openBtn.addEventListener('click', function(){ setTimeout(autoFitSeriesButtons, 60); }); }
  }, 600);
})();

function applyYtSearch() {
  var inp = document.getElementById("ytBgSearch");
  var raw = inp ? inp.value.trim() : '';
  if (!raw) return;
  // URLでない場合は検索ワードとして YouTube 検索URLに変換
  var url = /^https?:\/\//i.test(raw)
    ? raw
    : 'https://www.youtube.com/results?search_query=' + encodeURIComponent(raw);
  searchResultIds = []; searchResultPage = 0; currentUrlIndex = -1;
  prepareHost();
  ytBgFallbackUsed = false; safeBgRotate = 0;
  var myToken = ++ytSearchFetchToken;
  fetchAndCollect(url, function(r) {
    if (myToken !== ytSearchFetchToken) return;
    // ★ Shorts 専用: IFrame 直埋め込み
    if (r && r.shortsEmbed) {
      injectEmbedIframe(r.shortsEmbed, 'https://www.youtube.com/watch?v=' + r.shortsId, 'youtube');
      setTimeout(function() { syncVolumeFromSlider(); }, 300);
      return;
    }
    // 複数IDが取れた場合（検索結果など）は searchResultIds にセットして上から順に再生
    if (r && r.ytIds && r.ytIds.length > 1) {
      searchResultIds = r.ytIds;
      searchResultPage = 0;
      var vid = searchResultIds[0];
      instantiateYtBgPlayer(vid);
      updateNowPlaying('youtube', 'https://www.youtube.com/watch?v=' + vid);
    } else {
      launchFromCollected(r);
    }
    setTimeout(function() { syncVolumeFromSlider(); }, 300);
  });
}

// ★ [v31] 起動直後の「頭出し一時停止/自動再生ブロック」状態を確実に再生開始させる。
//   コールド起動時、YouTube の自動再生ポリシーによりプレイヤーが UNSTARTED(-1)/CUED(5)
//   のまま固まり、親ページからの playVideo() では復帰できないことがある
//   (YouTube は iframe 内の自前の再生ボタンのクリックを要求するが、背景iframeは
//    pointer-events:none のためクリックできない)。
//   シリーズボタンが効くのは loadVideoById() がユーザー操作(ジェスチャ)内で
//   動画を読み込み直し、自動再生が許可されるため。これと同じ経路で復帰させる。
function forcePlayBgPlayer(p) {
  if (!p) return;
  var st = -99;
  try { if (p.getPlayerState) st = p.getPlayerState(); } catch (e) {}
  try { if (p.playVideo) p.playVideo(); } catch (e2) {}
  // UNSTARTED(-1) / CUED(5) は playVideo() では起動できないため、
  // シリーズボタンと同じ loadVideoById() でこのジェスチャ内に強制ロードして再生する。
  if (st === -1 || st === 5) {
    try {
      var vid = currentStockVideoId || DEFAULT_BG_VIDEO_ID;
      var ss  = currentStockStartSeconds || 0;
      if (ss > 0) p.loadVideoById({ videoId: vid, startSeconds: ss });
      else p.loadVideoById(vid);
    } catch (e3) {}
  }
}

function bindYtControlsOnce() {
  if (ytControlsBound) return;
  ytControlsBound = true;
  var searchIn = document.getElementById("ytBgSearch");
  var applyBtn = document.getElementById("ytBgSearchApply");
  var onlyBtn = document.getElementById("ytBgOnlyToggle");
  var volWrap = document.getElementById("ytBgVolumeWrap");

  // 「背景で再生」チェックボックスは廃止（常に背景再生）。初期化処理は不要。

  // ▼▼▼ ここから追加（CLOSE / OPEN ボタンの動作） ▼▼▼
  var panelCloseBtn = document.getElementById("ytPanelClose");
  var panelOpenBtn = document.getElementById("ytPanelOpen");
  if (panelCloseBtn && panelOpenBtn && volWrap) {
    // CLOSEボタンを押した時の処理（パネルを隠してOPENボタンを表示）
    panelCloseBtn.addEventListener("click", function() {
      volWrap.style.display = "none";
      panelOpenBtn.style.display = "block";
    });
    // OPENボタンを押した時の処理（パネルを表示してOPENボタンを隠す）
    panelOpenBtn.addEventListener("click", function() {
      volWrap.style.display = ""; // 元のCSS(display:flex)に戻す
      panelOpenBtn.style.display = "none";
    });
  }
  if (searchIn) searchIn.value = '';

  // Series buttons — buildSeriesBtnsEarly() で既に生成済みの場合はスキップ
  buildSeriesBtnsEarly();
  // 生成直後にラベル自動短縮（CLOSEボタン強制表示）を実行
  if (typeof autoFitSeriesButtons === 'function') {
    setTimeout(autoFitSeriesButtons, 30);
    setTimeout(autoFitSeriesButtons, 300);
  }

  if (applyBtn) applyBtn.addEventListener("click", applyYtSearch, false);
  if (searchIn) searchIn.addEventListener("keydown", function(ev) {
    if (ev.key === "Enter") { ev.preventDefault(); applyYtSearch(); }
  }, false);
  var prevBtn = document.getElementById("ytBgPrev");
  var nextBtn = document.getElementById("ytBgNext");
  var rewBtn  = document.getElementById("ytBgRew");
  var ffBtn   = document.getElementById("ytBgFf");
  if (prevBtn) prevBtn.addEventListener("click", function() { skipToPrev(); }, false);
  if (nextBtn) nextBtn.addEventListener("click", function() { skipToNext(); }, false);
  if (rewBtn) rewBtn.addEventListener("click", function() {
    // ★ REW: 10秒巻き戻し（iframeモードは非対応 — skipToPrevにフォールバック）
    var p = ytBgPlayer;
    if (p && p.getCurrentTime && p.seekTo) {
      try {
        var t = p.getCurrentTime();
        p.seekTo(Math.max(0, t - 10), true);
        updateYtTransportUi();
      } catch(e) { skipToPrev(); }
    } else {
      skipToPrev();
    }
  }, false);
  if (ffBtn) ffBtn.addEventListener("click", function() {
    // ★ FF: 10秒早送り（iframeモードは非対応 — skipToNextにフォールバック）
    var p = ytBgPlayer;
    if (p && p.getCurrentTime && p.seekTo && p.getDuration) {
      try {
        var t = p.getCurrentTime();
        var dur = p.getDuration();
        p.seekTo(Math.min(dur, t + 10), true);
        updateYtTransportUi();
      } catch(e) { skipToNext(); }
    } else {
      skipToNext();
    }
  }, false);
  if (onlyBtn) onlyBtn.addEventListener("click", function() {
    var on = document.body.classList.toggle("yt-only-mode");
    onlyBtn.setAttribute("aria-pressed", on ? "true" : "false");
    onlyBtn.textContent = on ? "\u30b5\u30a4\u30c8\u306b\u623b\u308b" : "Youtube\u306b\u79fb\u52d5";
    setTimeout(function() { syncVolumeFromSlider(); }, 0);
  }, false);
  if (volWrap) volWrap.addEventListener("input", function(ev) {
    if (!ev.target || ev.target.id !== "ytBgVolume") return;
    // ★ [v36-BUG1] スライダー操作はユーザージェスチャ → 「音を出したい意思」を立てる。
    //   v35はここで __audioUnlocked=true を無条件に立てていたが、起動直後で
    //   プレイヤー未ready の場合 applyUnmuteFromSlider() が失敗しても確定フラグだけ
    //   立ってしまい、最初の動画がミュートのまま固まる原因だった。
    //   → 意思だけ立て、実際のアンミュート成立は applyUnmuteFromSlider()/
    //     syncVolumeFromSlider() の中でのみ __audioUnlocked を立てる。
    __wantAudio = true;
    applyUnmuteFromSlider();   // 成立すれば __audioUnlocked を立てる(iframeはmute差し替え)
    syncVolumeFromSlider();    // 未readyならリトライで後追い適用(__wantAudioを参照)
  }, false);
  // ★ [v20] タイトルをタップ/クリック → YouTubeへ画面遷移
  //   ストックURLに時間指定があればその時間で、無ければ頭出しで開く。
  //   (v16の「現在の再生位置から続き」仕様は廃止)
  var nowTitleEl = document.getElementById("ytNowTitle");
  if (nowTitleEl) {
    nowTitleEl.title = 'タップ → 動画/ページを開く';
    nowTitleEl.style.cursor = 'pointer';
    nowTitleEl.addEventListener("click", function(ev) {
      var sel = window.getSelection ? window.getSelection() : null;
      if (sel && sel.toString().length > 0) return; // テキスト選択中は無視
      var destUrl = buildNowPlayingNavUrl();
      if (!destUrl && typeof currentPlayingUrl !== 'undefined' && currentPlayingUrl) {
        destUrl = currentPlayingUrl;
      }
      if (destUrl) { window.location.assign(destUrl); }
    }, false);
  }

  var loopToggle = document.getElementById("ytBgLoopToggle");
  if (loopToggle) loopToggle.addEventListener("click", function() {
    ytBgLoop = !ytBgLoop;
    updateYtTransportUi();
  }, false);

  var playBtn = document.getElementById("ytBgPlayBtn");
  var stopBtn = document.getElementById("ytBgStopBtn");
  if (playBtn) playBtn.addEventListener("click", function() {
    var p = ytBgPlayer;
    if (!p) {
      var iframe = document.getElementById('yt-bg-embed-iframe');
      if (iframe) {
        var resumeSrc = iframe.dataset.pausedSrc || iframe.src;
        if (resumeSrc && resumeSrc !== 'about:blank') {
          if (resumeSrc.indexOf('autoplay=0') !== -1) resumeSrc = resumeSrc.replace('autoplay=0','autoplay=1');
          else if (resumeSrc.indexOf('autoplay=') === -1) resumeSrc += (resumeSrc.indexOf('?')===-1?'?':'&')+'autoplay=1';
          iframe.src = resumeSrc;
          iframe.dataset.pausedSrc = '';
        }
      }
      updateYtTransportUi(); startAutoSwitchTimer(); return;
    }
    forcePlayBgPlayer(p);
    syncVolumeFromSlider();
    updateYtTransportUi();
    startAutoSwitchTimer(); // ★ [v33] 再生再開時に自動切り替えタイマーを再開
  }, false);
  if (stopBtn) stopBtn.addEventListener("click", function() {
    cancelAutoSwitchTimer(); // ★ [v33] 一時停止中は自動切り替えカウントも止める
    var p = ytBgPlayer;
    if (!p) {
      var iframe = document.getElementById('yt-bg-embed-iframe');
      if (iframe) { iframe.dataset.pausedSrc = iframe.src; iframe.src = 'about:blank'; }
      updateYtTransportUi(); return;
    }
    try { if (p.pauseVideo) p.pauseVideo(); updateYtTransportUi(); } catch(e) {}
  }, false);
  bindYtBgInteractionOnce();
  bindYtCardHandoffOnce();
}

function hideYtCtxMenu() {
  var menu = document.getElementById("ytBgCtxMenu");
  if (!menu) return;
  menu.style.display = "none";
  menu.hidden = true;
}

function showYtCtxMenu(clientX, clientY) {
  var menu = document.getElementById("ytBgCtxMenu");
  if (!menu) return;
  menu.hidden = false;
  menu.style.display = "block";
  var w = menu.offsetWidth || 160;
  var h = menu.offsetHeight || 200;
  var x = Math.min(clientX, window.innerWidth - w - 6);
  var y = Math.min(clientY, window.innerHeight - h - 6);
  menu.style.left = Math.max(4, x) + "px";
  menu.style.top = Math.max(4, y) + "px";
}

function bindYtBgInteractionOnce() {
  if (ytCtxMenuBound) return;
  ytCtxMenuBound = true;
  var menu = document.getElementById("ytBgCtxMenu");
  function toggleBgPlayPause() {
    var now = Date.now();
    if (now - ytBgLastToggleMs < 320) return;
    ytBgLastToggleMs = now;
    var p = ytBgPlayer;
    // ★ [v11-BUG3] iframeモード中はiframeを直接操作
    if (!p || !p.getPlayerState) {
      var iframe = document.getElementById('yt-bg-embed-iframe');
      if (!iframe) return;
      if (iframe.src && iframe.src !== 'about:blank') {
        iframe.dataset.pausedSrc = iframe.src;
        iframe.src = 'about:blank';
      } else {
        var resumeSrc = iframe.dataset.pausedSrc || '';
        if (resumeSrc) {
          if (resumeSrc.indexOf('autoplay=0') !== -1) resumeSrc = resumeSrc.replace('autoplay=0','autoplay=1');
          else if (resumeSrc.indexOf('autoplay=') === -1) resumeSrc += (resumeSrc.indexOf('?')===-1?'?':'&')+'autoplay=1';
          iframe.src = resumeSrc;
          iframe.dataset.pausedSrc = '';
        }
      }
      updateYtTransportUi();
      return;
    }
    try {
      var YT = window.YT;
      if (!YT) return;
      var st = p.getPlayerState();
      if (st === YT.PlayerState.PLAYING) {
        if (p.pauseVideo) p.pauseVideo();
      } else {
        forcePlayBgPlayer(p);
        syncVolumeFromSlider();
      }
      updateYtTransportUi();
    } catch (e) {}
  }
  document.addEventListener("click", function(ev) {
    if (menu && !menu.hidden && menu.contains(ev.target)) return;
    if (menu && !menu.hidden) hideYtCtxMenu();
    if (ev.button !== 0) return;
    var el = ev.target;
    if (el && el.closest && el.closest("a,button,input,textarea,select,label,.yt-bg-vol-wrap,.yt-bg-ctx-menu,.card[data-lang-code]")) return;
    toggleBgPlayPause();
  }, true);
  document.addEventListener("contextmenu", function(ev) {
    var el = ev.target;
    if (el && el.closest && el.closest("#ytBgVolumeWrap,.yt-bg-ctx-menu,a,button,input,textarea,select,label")) return;
    ev.preventDefault();
    showYtCtxMenu(ev.clientX, ev.clientY);
  }, true);
  if (menu) {
    var btns = menu.querySelectorAll("[data-yt-ctx]");
    for (var i = 0; i < btns.length; i++) {
      btns[i].addEventListener("click", function(ev) {
        ev.preventDefault();
        ev.stopPropagation();
        var act = ev.currentTarget.getAttribute("data-yt-ctx");
        var p = ytBgPlayer;
        hideYtCtxMenu();
        if (!p) return;
        try {
          if (act === "play") {
            if (p.playVideo) p.playVideo();
            syncVolumeFromSlider();
            return;
          }
          if (act === "pause") {
            if (p.pauseVideo) p.pauseVideo();
            return;
          }
          if (act === "loop") {
            ytBgLoop = !ytBgLoop;
            updateYtTransportUi();
            return;
          }
          if (act === "mute") {
            var mu = p.isMuted && p.isMuted();
            if (mu) {
              if (p.unMute) p.unMute();
              syncVolumeFromSlider();
            } else {
              if (p.mute) p.mute();
            }
            return;
          }
          if (act === "seekBack" && p.getCurrentTime && p.seekTo) {
            p.seekTo(Math.max(0, p.getCurrentTime() - 10), true);
            return;
          }
          if (act === "seekFwd" && p.getCurrentTime && p.seekTo) {
            p.seekTo(p.getCurrentTime() + 10, true);
            return;
          }
          if (act === "volDown" || act === "volUp") {
            var vel = document.getElementById("ytBgVolume");
            var vv = vel ? (parseInt(vel.value, 10) || 0) : 0;
            vv += act === "volUp" ? 10 : -10;
            if (vv < 0) vv = 0;
            if (vv > 100) vv = 100;
            if (vel) vel.value = String(vv);
            syncVolumeFromSlider();
            return;
          }
          if (act === "openYt") {
            var vid = null;
            try {
              if (p.getVideoData) vid = p.getVideoData().video_id;
            } catch (e1) {}
            if (vid) window.open("https://www.youtube.com/watch?v=" + encodeURIComponent(vid), "_blank", "noopener,noreferrer");
          }
        } catch (e) {}
      });
    }
  }
}

// ------------------------------------------------------------------
// Now Playing 情報表示
// ------------------------------------------------------------------
function setNowPlayingDisplay(title, url) {
  var titleEl = document.getElementById('ytNowTitle');
  var urlEl   = document.getElementById('ytNowUrl');
  if (titleEl) {
    titleEl.textContent = title || '— Title Unknown —';
    // ★ [v24] タイトルクリックは動画/ページへ同タブ遷移
    titleEl.title = 'タップ → 動画/ページを開く';
  }
  if (urlEl) {
    if (url) {
      urlEl.textContent = url;
      urlEl.href = url;
      urlEl.setAttribute('data-no-translate', '1');
      if (urlEl.dataset) urlEl.dataset.translateProxied = '1';
      urlEl.setAttribute('rel', 'noopener noreferrer');
      urlEl.style.display = '';
      // ★ [v24] URLクリック → 外部サイト/YouTubeへ同タブ画面遷移
      //   YouTube直接動画URL → buildNowPlayingNavUrl() でストックURL由来の時間指定を付与
      //   YouTube検索/Google検索/その他URL → そのまま window.location.assign() で遷移
      urlEl.removeAttribute('target');
      (function(capturedUrl) {
        urlEl.onclick = function(ev) {
          ev.preventDefault();
          var sel = window.getSelection ? window.getSelection() : null;
          if (sel && sel.toString().length > 0) return; // テキスト選択中は無視
          var isYtDirect = /youtube\.com\/watch|youtu\.be\//.test(capturedUrl);
          var finalUrl = isYtDirect ? (buildNowPlayingNavUrl() || capturedUrl) : capturedUrl;
          window.location.assign(finalUrl);
        };
      })(url);
    } else {
      urlEl.textContent = '';
      urlEl.href = '#';
      urlEl.onclick = null;
      urlEl.style.display = 'none';
    }
  }
}

/** YouTubeプレイヤーからタイトル・URLを取得して表示 */
function updateNowPlayingFromYt() {
  try {
    if (!ytBgPlayer || !ytBgPlayer.getVideoData) return;
    var vd = ytBgPlayer.getVideoData();
    var title = (vd && vd.title) ? vd.title : null;
    var vid   = (vd && vd.video_id) ? vd.video_id : null;
    var url   = vid ? 'https://www.youtube.com/watch?v=' + vid : null;
    setNowPlayingDisplay(title, url);
  } catch(e) {
    setNowPlayingDisplay(null, null);
  }
}

/** Facebook / Googleドライブの場合、jina.ai経由でページをフェッチしてタイトルを探す */
function updateNowPlayingFromPage(pageUrl, type) {
  if (!pageUrl) { setNowPlayingDisplay(null, pageUrl || null); return; }
  // まず仮表示
  setNowPlayingDisplay('Searching...', pageUrl);
  fetch('https://r.jina.ai/' + pageUrl, { credentials: 'omit', mode: 'cors', headers: { 'x-respond-with': 'markdown' } })
    .then(function(r) { if (!r.ok) throw new Error('http'); return r.text(); })
    .then(function(text) {
      // <title>タグ or og:title を探す
      var title = null;
      var m;
      m = text.match(/<title[^>]*>([^<]{1,200})<\/title>/i);
      if (m) title = m[1].trim().replace(/\s*[-|]\s*(?:YouTube|Facebook|Google Drive).*$/i, '').trim();
      if (!title) {
        m = text.match(/og:title[^>]*content=["']([^"']{1,200})["']/i);
        if (m) title = m[1].trim();
      }
      if (!title) {
        // h1タグ
        m = text.match(/<h1[^>]*>([^<]{1,200})<\/h1>/i);
        if (m) title = m[1].replace(/<[^>]+>/g,'').trim();
      }
      setNowPlayingDisplay(title || null, pageUrl);
    })
    .catch(function() {
      setNowPlayingDisplay(null, pageUrl);
    });
}

/** 再生開始時に呼ぶ — type と url を渡す */
function updateNowPlaying(type, url) {
  currentPlayingType = type || '';
  currentPlayingUrl  = url  || '';
  __iframeMode = false;
  var myToken = ++__nowPlayingToken;
  if (type === 'youtube') {
    setTimeout(function() { if (myToken !== __nowPlayingToken) return; updateNowPlayingFromYt(); }, 800);
    setTimeout(function() { if (myToken !== __nowPlayingToken) return; updateNowPlayingFromYt(); }, 2500);
  } else if (type === 'facebook' || type === 'gdrive') {
    updateNowPlayingFromPage(url, type);
  } else {
    setNowPlayingDisplay(null, url || null);
  }
}

function markBgReady() {
  try { document.body.classList.add("yt-bg-ready"); } catch (e) {}
}

function isLikelyAdTitle(t) {
  if (!t || typeof t !== "string") return false;
  if (/[広告]|スポンサー|Advertisement|Sponsored|^\s*Ad\s| 広告/i.test(t)) return true;
  return false;
}

function skipIfAd(player) {
  try {
    if (!player || !player.getVideoData) return;
    var vd = player.getVideoData();
    var title = (vd && vd.title) ? vd.title : "";
    if (isLikelyAdTitle(title)) {
      if (player.nextVideo) player.nextVideo();
    }
  } catch (e) {}
}

function clearAdTimer() {
  if (adCheckTimer) {
    clearInterval(adCheckTimer);
    adCheckTimer = null;
  }
}

function loadSafeBgVideo(player, idx) {
  var id = SAFE_BG_VIDEO_IDS[idx % SAFE_BG_VIDEO_IDS.length];
  try {
    if (player && player.loadVideoById) player.loadVideoById(id);
  } catch (e) {}
}

function onPlayerError(ev) {
  var p = ev.target;
  // ★ destroyYtBgPlayer 後に遅延発火した古いエラーイベントは無視
  if (p !== ytBgPlayer) return;
  try {
    // ★ BUG FIX: 埋め込み再生不可動画(エラーコード 101/150)の場合、
    //   reloadYtBackground() で urls[0] に戻すのではなく、
    //   同シリーズの次のURLへスキップする
    var errCode = (ev && typeof ev.data !== 'undefined') ? ev.data : 0;
    var isEmbedDenied = (errCode === 101 || errCode === 150);
    if (isEmbedDenied) {
      var validUrls2 = getValidUrls();
      if (validUrls2.length > 1) {
        var nextIdx2 = (currentUrlIndex + 1) % validUrls2.length;
        if (!window.__onErrorRetryCount) window.__onErrorRetryCount = 0;
        window.__onErrorRetryCount++;
        if (window.__onErrorRetryCount <= validUrls2.length) {
          playAtUrlIndex(nextIdx2, 'next');
          return;
        }
        window.__onErrorRetryCount = 0;
      }
    } else {
      window.__onErrorRetryCount = 0;
    }
    if (!ytBgFallbackUsed) {
      ytBgFallbackUsed = true;
      reloadYtBackground();
      return;
    }
    if (safeBgRotate < SAFE_BG_VIDEO_IDS.length) {
      loadSafeBgVideo(p, safeBgRotate);
      safeBgRotate++;
      try { if (p.playVideo) p.playVideo(); } catch (e1) {}
      return;
    }
    try {
      if (p && p.loadVideoById) p.loadVideoById(DEFAULT_BG_VIDEO_ID);
      if (p && p.playVideo) p.playVideo();
    } catch (e2) {}
  } catch (e) {
    try {
      if (p && p.loadVideoById) p.loadVideoById(DEFAULT_BG_VIDEO_ID);
      if (p && p.playVideo) p.playVideo();
    } catch (e3) {}
  }
}

function onPlayerStateChange(ev) {
  var p = ev.target;
  var YT = window.YT;
  if (!YT) return;
  clearAdTimer();
  if (ev.data === YT.PlayerState.PLAYING || ev.data === YT.PlayerState.BUFFERING) {
    markBgReady();
  }
  updateYtTransportUi();
  if (ev.data === YT.PlayerState.PLAYING) {
    setTimeout(function() { skipIfAd(p); }, 500);
    setTimeout(function() { skipIfAd(p); }, 2000);
    adCheckTimer = setInterval(function() { skipIfAd(p); }, 3500);
    // ★ BUG FIX: setPlaybackQuality('hd2160') 削除 → ABR自動適応に委ねる
    // タイトル更新（API経由）
    setTimeout(function() { updateNowPlayingFromYt(); }, 600);
    // ★ [v34-BUG1] 再生開始(PLAYING)時に音量を再適用。
    //   起動直後の最初の動画は onPlayerReady 時点でまだ unMute/setVolume が
    //   反映されないケースがあるため、ここでも一度同期する。
    syncVolumeFromSlider();
    return;
  }
  if (ev.data === YT.PlayerState.ENDED) {
    // ★ destroyYtBgPlayer 後に遅延発火した古いイベントを無視する
    //    (switchSeries 直後など、既に別の再生が開始している場合はスキップしない)
    if (p !== ytBgPlayer) return;
    // ★ [v34-BUG2] 自然終了時に60秒自動切替タイマーが重複して走らないようキャンセルしておく
    //   (次の動画開始時に instantiateYtBgPlayer/injectEmbedIframe が再度開始する)
    cancelAutoSwitchTimer();
    try { skipToNext(); } catch(e) {}
  }
}

function onPlayerReady(ev) {
  var p = ev.target;
  bindYtControlsOnce();
  bindAudioUnlockOnce();
  safeBgRotate = 0;
  try {
    // ★ [v36-BUG1] ユーザーが音を出したい意思(__wantAudio)を表明済みなら、
    //   プレイヤーが ready になった今こそアンミュートを適用する。これにより
    //   「起動直後にスライダーを触ったが当時は未readyで効かなかった」ケースでも
    //   最初の動画にちゃんと音が戻る。意思が無ければミュートのまま自動再生。
    if (__wantAudio) {
      syncVolumeFromSlider();
    } else {
      try { if (p.mute) p.mute(); } catch (e0) {}
    }
    if (ytHandoffStartPaused) {
      ytHandoffStartPaused = false;
      if (p.pauseVideo) p.pauseVideo();
    } else {
      if (p.playVideo) p.playVideo();
    }
    updateYtTransportUi();
  } catch (e) {}
}

function instantiateYtBgPlayer(videoId, startSeconds) {
  if (!window.YT || !YT.Player) return;
  __skipChainCount = 0; // 実際に動画が再生開始したのでSKIP連鎖カウンタをリセット
  var vid = videoId || DEFAULT_BG_VIDEO_ID;
  var ss  = parseInt(startSeconds, 10) || 0;
  // ★ [v20] この動画のストックURL由来の開始秒数を記録（時間指定が無ければ0=頭出し）。
  //   NOW PLAYINGクリック時のYouTube遷移先 ?t= 判定に使用する。
  currentStockVideoId      = vid;
  currentStockStartSeconds = ss;

  // ★ [v33] 新しい動画の再生開始 → 自動切り替えタイマーをリスタート
  startAutoSwitchTimer();



  // ★ BUG FIX: プレイヤーが既に存在する場合は destroy せず loadVideoById で差し替え
  //   → DOM破壊＆再生成によるモバイルでのバッファリング再起動を防止
  if (ytBgPlayer) {
    try {
      if (ss > 0) {
        ytBgPlayer.loadVideoById({ videoId: vid, startSeconds: ss });
      } else {
        ytBgPlayer.loadVideoById(vid);
      }
    } catch(e) {}
    return;
  }

  var host = document.getElementById("yt-bg-player-host");
  if (!host) return;
  // ★ [v36-BUG1] 未表明(最初)は mute=1 で確実に自動再生。ユーザーが音を出したい
  //   意思(__wantAudio)を表明済みなら、2本目以降は最初から mute無しで生成する。
  bindAudioUnlockOnce();
  var pVars = {
    autoplay: 1,
    mute: __wantAudio ? 0 : 1,
    controls: 0,
    rel: 0,
    modestbranding: 1,
    playsinline: 1,
    enablejsapi: 1,
    iv_load_policy: 3,
    // ★ BUG FIX: vq:'hd2160' を削除 → YouTube の ABR(自動ビットレート適応)に委ねる
    //   スマホ環境で4K強制指定するとWifi良好でもバッファリング途切れが発生するため
    cc_load_policy: 0
  };
  if (ss > 0) pVars.start = ss;
  ytBgPlayer = new YT.Player("yt-bg-player-host", {
    videoId: vid,
    width: "100%",
    height: "100%",
    playerVars: pVars,
    events: {
      onReady: onPlayerReady,
      onStateChange: onPlayerStateChange,
      onError: onPlayerError
    }
  });
}

function createYtBgPlayer() {
  if (!window.YT || !YT.Player) return;
  if (ytBgPlayer) return;
  var host = document.getElementById("yt-bg-player-host");
  if (!host) return;
  // ★ [BUGFIX] 操作系(STOP/PLAY/LOOP ボタン・画面タップ一時停止)のバインドは
  //   従来 onPlayerReady() 内でのみ実行していた。しかし起動時の最初の1本が
  //   YouTube Shorts の場合は YT.Player ではなく素の <iframe> を直埋め込みするため
  //   onPlayerReady() が発火せず、STOPボタンも画面タップも無反応だった。
  //   → プレイヤー生成に依存せず、API ready 時点で一度だけ確実にバインドする。
  //   (bindYtControlsOnce は ytControlsBound ガードで多重実行を防止済み)
  bindYtControlsOnce();
  var ho = consumeYtHandoffHash();
  if (ho && applyYtHandoffParams(ho)) {
    // 他ページから引き継いだ場合
    instantiateYtBgPlayer(ho.v);
    return;
  }
  // ★ 初回起動: イントロ再生シーケンスを開始
  //   (英語GT→日本語GT×2→Cancer Therapy1全→Cancer Therapy2全→以後 全LIST連続)
  startIntroSequence();
}

function initYtBgPlayer() {
  if (!window.YT || !window.YT.Player) return;
  createYtBgPlayer();
}

window.onYouTubeIframeAPIReady = initYtBgPlayer;

(function scheduleYtBgInit() {
  function tryInit() {
    if (window.YT && window.YT.Player) {
      initYtBgPlayer();
      return true;
    }
    return false;
  }
  if (tryInit()) return;
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", function() { tryInit(); }, false);
  }
  var n = 0;
  var tick = setInterval(function() {
    n++;
    if (tryInit() || n > 300) clearInterval(tick);
  }, 50);
})();
if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", function() { bindYtCardHandoffOnce(); buildSeriesBtnsEarly(); }, false);
} else {
  bindYtCardHandoffOnce(); buildSeriesBtnsEarly();
}

// ★ [v15] 外部動画ページ(YouTube等)からブラウザバックで戻ってきた場合の自動処理
// sessionStorage.__ytReturnMode=1 がセットされていたら:
//   → パネルを開く → 非背景モードなら次の動画URLへ自動遷移を繰り返す
window.addEventListener('pageshow', function(ev) {
  var flag;
  try { flag = sessionStorage.getItem('__ytReturnMode'); } catch(e) { flag = null; }
  if (!flag) return;
  try { sessionStorage.removeItem('__ytReturnMode'); } catch(e){}
  // パネルを開く
  var volWrap = document.getElementById('ytBgVolumeWrap');
  var openBtn = document.getElementById('ytPanelOpen');
  if (volWrap) volWrap.style.display = '';
  if (openBtn) openBtn.style.display = 'none';
  // 非背景モードなら次の動画へ自動遷移
  if (!ytBgPlayInBackground) {
    setTimeout(function() {
      try { skipToNext(); } catch(e) {}
    }, 600);
  }
}, false);
})();
</script>



<!-- ========== ロゴ描画 & YouTube背景 JS (index.html_20260421から復元) ========== -->
<script>
// ========================
// /top制御（統合版: index.phpは常にルート扱い）
// ========================
const isTop = false;

if(isTop){
 document.getElementById("logoWrap")?.remove();
 document.getElementById("logoModeBar")?.remove();
}

// ========================
// GIF
// ========================
const domain = location.hostname.replace("www","");
const logoImg = document.getElementById("logoGif");
if(logoImg){
 logoImg.src = `https://${domain}/images/logo.gif`;
}

// ========================
// 3D パーティクルロゴ + YouTube音楽連動
// ========================
if(!isTop){

// --- モードボタン ---
let logoMode = 'scroll';
let _triggerExplodeFn = null; // canvas初期化後にセット
let _resetCycleFn    = null; // canvas初期化後にセット

document.querySelectorAll('.logo-mode-btn').forEach(btn=>{
  btn.addEventListener('click',()=>{
    document.querySelectorAll('.logo-mode-btn').forEach(b=>b.classList.remove('active'));
    btn.classList.add('active');
    logoMode = btn.dataset.mode;
    if(_resetCycleFn) _resetCycleFn();           // サイクルリセット
    if(logoMode==='explode' && _triggerExplodeFn) _triggerExplodeFn();
  });
});

// --- Dance Fixed ジャンル選択ボタン ---
window.danceFixedGenre = 'kabuki'; // デフォルト
document.querySelectorAll('.dance-fixed-btn').forEach(btn=>{
  btn.addEventListener('click',()=>{
    document.querySelectorAll('.dance-fixed-btn').forEach(b=>b.classList.remove('active'));
    btn.classList.add('active');
    window.danceFixedGenre = btn.dataset.genre;
    // Dance Fixed モードでなければ自動で切替
    if(logoMode !== 'danceFixed'){
      const fixedBtn = document.querySelector('.logo-mode-btn[data-mode="danceFixed"]');
      if(fixedBtn) fixedBtn.click();
    }
  });
});

// --- YouTube音量を周期的にポーリングして擬似音圧を取得 ---
let ytEnergy = 0; // 0~1
let ytPlaying = false;
(function ytPoll(){
  try {
    if(window.ytBgPlayer && ytBgPlayer.getPlayerState){
      const st = ytBgPlayer.getPlayerState();
      ytPlaying = (st === 1);
      if(ytPlaying){
        const vol = ytBgPlayer.getVolume ? ytBgPlayer.getVolume() : 50;
        // 音量を基本エネルギーとして使い、周期的な変動を加える
        const base = vol / 100;
        const t = performance.now() / 1000;
        // 複数のサイン波を重ねてリアルな音楽っぽい波形を擬似生成
        const wave =
          0.4 * Math.abs(Math.sin(t * 2.3)) +
          0.25 * Math.abs(Math.sin(t * 5.7)) +
          0.2 * Math.abs(Math.sin(t * 11.1)) +
          0.15 * Math.abs(Math.sin(t * 0.8));
        ytEnergy = base > 0.01 ? Math.min(1, wave * base * 1.6) : 0;
      } else {
        ytEnergy *= 0.92;
      }
    }
  } catch(e) {}
  setTimeout(ytPoll, 80);
})();

// --- Canvas ロゴ ---
const canvas = document.getElementById('logoCanvas');
if(canvas){
  const ctx = canvas.getContext('2d');
  const TEXT = 'audiocafe.tokyo';
  const GRAD_SPEED = 18;

  // =============================================
  // 解像度対応リサイズ（最大4K / 30FPS 相当）
  // =============================================
  let CW = 1, CH = 1;
  function resize(){
    const dpr = Math.min(window.devicePixelRatio || 1, 4); // 最大4x = 4K/8K対応
    CW = canvas.offsetWidth;
    CH = canvas.offsetHeight;
    canvas.width  = Math.round(CW * dpr);
    canvas.height = Math.round(CH * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    initParticles();
  }

  // =============================================
  // フォントサイズ計算（共通）
  // =============================================
  function calcFontSize(w, h){
    return Math.min(w * 0.93 / TEXT.length * 1.62, h * 0.70);
  }

  // =============================================
  // 帆船描画（波モード専用）
  // =============================================
  // 船のヨー角（度）: 0=正面, 90=左, -90=右, 180=後ろ
  // ターゲットは ±75° に固定して正面・後ろを避ける
  let shipYawDeg = 75; // 初期は左向き

  function drawSailingShip(ctx, now, W, H, amp, yawDeg){
    // 船のX座標: ロゴ左端 から "audiocafe" の末尾（ドットの直前）までの中央
    const leftPad = 8;
    const fs = calcFontSize(W, H);
    ctx.save();
    ctx.font = `900 ${fs}px 'Segoe UI',system-ui,sans-serif`;
    const widthBeforeDot = ctx.measureText('audiocafe').width;
    ctx.restore();
    const shipCX = leftPad + widthBeforeDot / 2;

    const shipScale = Math.min(W, H) * 0.18;
    const cy = H * 0.28;

    // 揺れ
    const bobY = Math.sin(now * 1.1) * 6 * amp + Math.sin(now * 2.3) * 2 * amp;
    const bobX = Math.cos(now * 0.9) * 8 * amp + Math.cos(now * 1.8) * 3 * amp;
    const roll = (Math.sin(now * 1.1) * 0.12 + Math.sin(now * 2.3) * 0.04) * amp;

    // --- 3D パース計算 ---
    const yaw = yawDeg * Math.PI / 180; // ラジアン
    const cosY = Math.cos(yaw);  // -1〜1: 横幅スケール
    const sinY = Math.sin(yaw);  // -1〜1: 奥行き方向 (正=左向き)

    // 船体の横幅係数（cosYで透視変形）
    const hullW = 55;           // 最大半幅
    const hullWScaled = hullW * Math.abs(cosY); // 正面向きで細くなる

    // 帆の奥行き方向（sinYで手前/奥の帆の見え方を変える）
    const sailDepth = sinY;     // 1=左向き時に帆が手前, -1=右向き時

    ctx.save();
    ctx.translate(shipCX + bobX, cy + bobY);
    ctx.rotate(roll);
    ctx.scale(shipScale / 100, shipScale / 100);

    const sv = ctx.shadowBlur;

    // --- 船体（hull）3D ---
    // 船底のカーブを cosY で横伸縮
    ctx.beginPath();
    ctx.moveTo(-hullWScaled, 0);
    ctx.bezierCurveTo(-hullWScaled - 5 * Math.abs(cosY), 8,
                      -hullWScaled * 0.7, 22, 0, 24);
    ctx.bezierCurveTo( hullWScaled * 0.7, 22,
                       hullWScaled + 5 * Math.abs(cosY), 8,
                       hullWScaled, 0);
    ctx.closePath();
    // 左向き/右向きで光の当たり方を変える
    const hullLight = cosY > 0 ? '#9a5c22' : '#5c3010';
    ctx.fillStyle = hullLight;
    ctx.shadowColor = 'rgba(0,0,0,0.55)';
    ctx.shadowBlur = 10;
    ctx.fill();
    ctx.strokeStyle = '#3a1a05';
    ctx.lineWidth = 1.8;
    ctx.stroke();

    // 船体側面の陰影ライン（3D感）
    if(Math.abs(cosY) > 0.15){
      ctx.beginPath();
      ctx.moveTo(-hullWScaled, 0);
      ctx.lineTo( hullWScaled, 0);
      ctx.strokeStyle = cosY > 0 ? '#c8803a' : '#7a4020';
      ctx.lineWidth = 2.5;
      ctx.shadowBlur = 0;
      ctx.stroke();
    }

    // 船首の飾り（バウスプリット）- 向きに応じて左右に
    const bowDir = cosY >= 0 ? -1 : 1;
    ctx.beginPath();
    ctx.moveTo(bowDir * hullWScaled, -2);
    ctx.lineTo(bowDir * (hullWScaled + 18), -12);
    ctx.strokeStyle = '#8b5e2a';
    ctx.lineWidth = 2.5;
    ctx.shadowBlur = 0;
    ctx.stroke();

    // --- マスト（3D: 位置をsinYで微妙にずらす）---
    const mastX = sinY * 6; // 奥行きで少しずれて見える
    ctx.beginPath();
    ctx.moveTo(mastX, 2);
    ctx.lineTo(mastX, -80);
    ctx.strokeStyle = '#8b5e2a';
    ctx.lineWidth = 3.5;
    ctx.shadowBlur = 0;
    ctx.stroke();

    // --- ヤード（横桁）---
    const yardW = 36 * Math.abs(cosY) + 8; // 正面向きでも少し見える
    ctx.beginPath();
    ctx.moveTo(mastX - yardW, -40);
    ctx.lineTo(mastX + yardW, -40);
    ctx.strokeStyle = '#7a5020';
    ctx.lineWidth = 2.5;
    ctx.stroke();

    // --- メインセイル（3D: cosYで幅、sailDepthで奥行きカーブ）---
    const sailBow = Math.sin(now * 1.4) * 7 * amp * Math.abs(cosY);
    const sailW = yardW * 0.95;
    const sailCurve = sailDepth * 18 + sailBow; // 手前/奥への膨らみ

    ctx.beginPath();
    ctx.moveTo(mastX - sailW, -38);
    ctx.bezierCurveTo(mastX - sailW * 0.5 + sailCurve, -22,
                      mastX - sailW * 0.3 + sailCurve, -10,
                      mastX - sailW * 0.2, 2);
    ctx.lineTo(mastX + sailW * 0.2, 2);
    ctx.bezierCurveTo(mastX + sailW * 0.3 + sailCurve, -10,
                      mastX + sailW * 0.5 + sailCurve, -22,
                      mastX + sailW, -38);
    ctx.closePath();

    // 光の当たり方で帆の色を変える
    const sailBrightness = 0.6 + 0.4 * Math.abs(cosY);
    const sg = ctx.createLinearGradient(mastX - sailW, -38, mastX + sailW, 2);
    sg.addColorStop(0, `rgba(${Math.round(255*sailBrightness)},${Math.round(250*sailBrightness)},${Math.round(230*sailBrightness)},0.95)`);
    sg.addColorStop(1, `rgba(${Math.round(220*sailBrightness)},${Math.round(205*sailBrightness)},${Math.round(175*sailBrightness)},0.90)`);
    ctx.fillStyle = sg;
    ctx.shadowColor = 'rgba(100,150,255,0.25)';
    ctx.shadowBlur = 5;
    ctx.fill();
    ctx.strokeStyle = 'rgba(160,140,100,0.7)';
    ctx.lineWidth = 1.2;
    ctx.stroke();

    // --- トップセイル ---
    const tsW = 18 * Math.abs(cosY) + 4;
    const tsBow = Math.sin(now * 1.8 + 0.5) * 5 * amp * Math.abs(cosY);
    const tsCurve = sailDepth * 10 + tsBow;
    ctx.beginPath();
    ctx.moveTo(mastX - tsW, -42);
    ctx.bezierCurveTo(mastX - tsW * 0.5 + tsCurve, -58,
                      mastX + tsCurve * 0.5, -68,
                      mastX, -78);
    ctx.bezierCurveTo(mastX + tsCurve * 0.5, -68,
                      mastX + tsW * 0.5 + tsCurve, -58,
                      mastX + tsW, -42);
    ctx.closePath();
    ctx.fillStyle = `rgba(${Math.round(245*sailBrightness)},${Math.round(240*sailBrightness)},${Math.round(220*sailBrightness)},0.88)`;
    ctx.shadowBlur = 3;
    ctx.fill();
    ctx.strokeStyle = 'rgba(160,140,100,0.6)';
    ctx.lineWidth = 1.0;
    ctx.stroke();

    // --- 旗（マスト頂上）---
    const flagDir = cosY >= 0 ? 1 : -1;
    const flagWave = Math.sin(now * 3.5) * 5 * amp;
    ctx.beginPath();
    ctx.moveTo(mastX, -80);
    ctx.lineTo(mastX + flagDir * (16 + flagWave), -72);
    ctx.lineTo(mastX + flagDir * (14 + flagWave * 0.5), -66);
    ctx.lineTo(mastX, -72);
    ctx.closePath();
    ctx.fillStyle = '#ef4444';
    ctx.shadowColor = 'rgba(239,68,68,0.7)';
    ctx.shadowBlur = 6;
    ctx.fill();

    // --- ロープ ---
    ctx.beginPath();
    ctx.moveTo(mastX - sailW, -38);
    ctx.lineTo(-hullWScaled, 2);
    ctx.moveTo(mastX + sailW, -38);
    ctx.lineTo( hullWScaled, 2);
    ctx.strokeStyle = 'rgba(140,100,50,0.55)';
    ctx.lineWidth = 1.0;
    ctx.shadowBlur = 0;
    ctx.stroke();

    ctx.shadowBlur = sv;
    ctx.restore();
  }

  // =============================================
  // スクロール・波モード: Canvas2D テキスト直接描画
  // =============================================
  function drawTextGradient(now, waveOffset){
    ctx.clearRect(0, 0, CW, CH);
    const fs = calcFontSize(CW, CH);
    ctx.font = `900 ${fs}px 'Segoe UI',system-ui,sans-serif`;
    ctx.textAlign = 'left';
    ctx.textBaseline = 'middle';

    const textW = ctx.measureText(TEXT).width;
    const leftPad = 8;
    const baseY = CH / 2;

    // 音量連動: グローと微pulseで反応
    const e = (typeof ytEnergy === 'number') ? ytEnergy : 0;
    const pulse = 1 + e * 0.05; // 最大 +5% scale

    // 音量でグラデーションの流速を少し速める
    const speedMult = 1 + e * 0.8;
    const gradShift = (now * GRAD_SPEED * speedMult / 360 * textW * 1.5) % textW;
    const gx0 = leftPad - gradShift;
    const gx1 = gx0 + textW * 1.5;
    const grad = ctx.createLinearGradient(gx0, 0, gx1, 0);
    const stops = [
      [0,    '#a855f7'],
      [0.08, '#3b82f6'],
      [0.20, '#22d3ee'],
      [0.32, '#22c55e'],
      [0.45, '#facc15'],
      [0.57, '#f97316'],
      [0.68, '#ef4444'],
      [0.80, '#ec4899'],
      [0.90, '#a855f7'],
      [1.00, '#3b82f6'],
    ];
    stops.forEach(([s, c]) => grad.addColorStop(s, c));

    if(waveOffset){
      const chars = TEXT.split('');
      let curX = leftPad;
      chars.forEach((ch) => {
        const chW = ctx.measureText(ch).width;
        const ratio = (curX + chW/2 - leftPad) / textW;
        const dy = waveOffset(ratio, now);
        ctx.save();
        ctx.shadowColor = 'rgba(168,85,247,0.6)';
        ctx.shadowBlur = 18 + e * 18;
        ctx.fillStyle = grad;
        ctx.fillText(ch, curX, baseY + dy);
        ctx.restore();
        curX += chW;
      });
    } else {
      ctx.save();
      ctx.shadowColor = 'rgba(168,85,247,0.5)';
      ctx.shadowBlur = 16 + e * 20;
      ctx.fillStyle = grad;
      ctx.translate(leftPad + textW/2, baseY);
      ctx.scale(pulse, pulse);
      ctx.fillText(TEXT, -textW/2, 0);
      ctx.restore();
    }
  }

  // =============================================
  // 爆発・オービットモード: パーティクル
  // =============================================
  let particles = [];
  let exploding = false;
  let explodeTimer = 0;
  const EXPLODE_HOLD = 90;
  const REFORM_SPEED = 0.025; // ゆっくり戻る

  function getTextPixels(w, h){
    const scale = Math.min(window.devicePixelRatio || 1, 4);
    const ow = Math.round(w * scale);
    const oh = Math.round(h * scale);
    const off = document.createElement('canvas');
    off.width = ow; off.height = oh;
    const ox = off.getContext('2d');
    const fs = calcFontSize(w, h) * scale;
    ox.font = `900 ${fs}px 'Segoe UI',system-ui,sans-serif`;
    ox.fillStyle = '#fff';
    ox.textAlign = 'left';
    ox.textBaseline = 'middle';
    ox.fillText(TEXT, 8 * scale, oh / 2);
    const d = ox.getImageData(0, 0, ow, oh).data;
    const pts = [];
    const step = Math.max(2, Math.round(scale * 2.5));
    for(let y = 0; y < oh; y += step){
      for(let x = 0; x < ow; x += step){
        if(d[(y * ow + x) * 4 + 3] > 128){
          pts.push({ x: x / scale, y: y / scale });
        }
      }
    }
    return pts;
  }

  function initParticles(){
    const W = CW, H = CH;
    if(!W || !H) return;
    const pts = getTextPixels(W, H);
    if(!pts.length) return;
    particles = pts.map(p => ({
      tx: p.x, ty: p.y,
      x: p.x, y: p.y,   // 最初から元位置に配置（ちらつき防止）
      vx: 0, vy: 0,
      ex: (Math.random()-0.5)*18,
      ey: (Math.random()-0.5)*14 - 6,
      size: Math.random()*1.6+1.0,
      phase:  Math.random()*Math.PI*2,
      phaseY: Math.random()*Math.PI*2,
    }));
    exploding = false;
    explodeTimer = 0;
  }

  function particleColor(p, now, W){
    const hue = (p.tx / W * 360 + now * GRAD_SPEED) % 360;
    return `hsl(${hue},100%,62%)`;
  }

  function triggerExplode(){
    exploding = true;
    explodeTimer = 0;
    particles.forEach(p => {
      const angle = Math.atan2(p.ty - CH/2, p.tx - CW/2);
      const speed = 8 + Math.random()*16;
      p.ex = Math.cos(angle)*speed + (Math.random()-0.5)*10;
      p.ey = Math.sin(angle)*speed + (Math.random()-0.5)*10;
    });
  }

  // =============================================
  // サイクル管理
  // EFFECT_SEC: アクション時間
  // REST_SEC:   静止（元ロゴ表示）時間 ← 2倍にして10秒
  // =============================================
  const EFFECT_SEC = 5.0;
  const REST_SEC   = 10.0; // 5秒→10秒（2倍）
  let cycleStart = performance.now() / 1000;
  let cycleSubPhase = 'rest'; // 最初は静止から始める

  function updateCycle(now, mode){
    const elapsed = now - cycleStart;
    if(cycleSubPhase === 'effect' && elapsed >= EFFECT_SEC){
      cycleSubPhase = 'rest'; cycleStart = now;
    } else if(cycleSubPhase === 'rest' && elapsed >= REST_SEC){
      cycleSubPhase = 'effect'; cycleStart = now;
      if(mode === 'explode') triggerExplode();
    }
  }

  const resetCycle = () => {
    cycleStart = performance.now() / 1000;
    // explodeは即爆発させるためeffectから、wave/orbitもeffectから開始
    cycleSubPhase = 'effect';
  };

  // 船のヨー角（度）: 75=左向き, -75=右向き（正面0°/後ろ180°を避ける）

  // =============================================
  // Dance ヘルパー: ジャンル定義 + 振り付け + AI判定
  // 全ジャンル: 歌舞伎、エジプト、インド、HIPHOP、K-POP、ラテン、オーケストラ、JAZZ、民族、フリースタイル
  // =============================================

  // ジャンル表示名
  const DANCE_GENRE_NAMES = {
    kabuki:    '🎭 歌舞伎',
    egypt:     '🏛 エジプト',
    india:     '🕉 インド',
    hiphop:    '🎤 HIPHOP',
    kpop:      '💖 K-POP',
    latin:     '💃 ラテン',
    orchestra: '🎻 オーケストラ',
    jazz:      '🎷 JAZZ',
    ethnic:    '🪘 民族',
    freestyle: '✨ フリースタイル',
  };

  // ジャンル色パレット
  const DANCE_GENRE_COLORS = {
    kabuki:    ['#d71b3b', '#1a1a1a', '#ffd700', '#ffffff'],
    egypt:     ['#ffd700', '#d4a017', '#3fb6bc', '#8b4513'],
    india:     ['#ff6f00', '#ff9933', '#ec407a', '#138808'],
    hiphop:    ['#ff0080', '#8000ff', '#00ffff', '#ffff00'],
    kpop:      ['#ff6b9d', '#c471ed', '#12c2e9', '#f7797d'],
    latin:     ['#ff0040', '#ff8c00', '#ffd700', '#ff1493'],
    orchestra: ['#4b0082', '#9370db', '#daa520', '#f5f5dc'],
    jazz:      ['#2e1a47', '#6a0dad', '#d4af37', '#4169e1'],
    ethnic:    ['#8b4513', '#cd853f', '#d2691e', '#ff4500'],
    freestyle: ['#00ffff', '#ff00ff', '#ffff00', '#00ff00'],
  };

  // 1文字分のダンス振り付けを返す (dx, dy, rot, scale)
  function danceMotionForChar(genre, now, i, ratio, beat){
    let dx = 0, dy = 0, rot = 0, scale = 1;

    if(genre === 'kabuki'){
      // 歌舞伎: 見得を切るポーズ。ゆったり大きな動き→止まる
      const pose = Math.floor(now * 0.5) % 4;
      const poseT = (now * 0.5) % 1;
      const freeze = poseT < 0.3 ? 1 : poseT > 0.7 ? 1 : Math.sin((poseT - 0.3) * Math.PI / 0.4);
      const tilt = [0, 0.15, -0.12, 0.2][pose];
      dy = Math.sin(ratio * Math.PI) * 10 * (1 - freeze) + beat * 6;
      rot = tilt * (1 - freeze * 0.7);
      scale = 1 + beat * 0.08;
    }
    else if(genre === 'egypt'){
      // エジプト: 角張った横スライド、ヒエログリフ風
      const step = Math.floor(now * 3);
      const stepT = (now * 3) % 1;
      dx = (step % 2 === 0 ? 1 : -1) * (8 + beat * 8) * Math.pow(stepT, 2);
      dy = -Math.abs(Math.sin(now * Math.PI * 2 + i * 0.5)) * (6 + beat * 6);
      rot = 0;
      scale = 1 + beat * 0.07;
    }
    else if(genre === 'india'){
      // インド: 首ワッブル + 螺旋
      const wobble = Math.sin(now * 3 + i * 0.3) * (12 + beat * 10);
      dx = wobble;
      dy = Math.cos(now * 2.5 + i * 0.2) * (8 + beat * 8);
      rot = Math.sin(now * 3) * 0.1;
      scale = 1 + Math.sin(now * 4 + i) * 0.08 + beat * 0.08;
    }
    else if(genre === 'hiphop'){
      // HIPHOP: 激しいバウンス、ポッピング
      const bounce = Math.pow(Math.abs(Math.sin(now * Math.PI * 3 + i * 0.4)), 3);
      dy = -bounce * (18 + beat * 20);
      dx = Math.sin(now * 8 + i) * (3 + beat * 6);
      rot = (Math.random() < 0.05 ? (Math.random() - 0.5) * 0.3 : 0) * (0.5 + beat);
      scale = 1 + bounce * 0.15 + beat * 0.12;
    }
    else if(genre === 'kpop'){
      // K-POP: シンクロしたウェーブ
      const wave = Math.sin(ratio * Math.PI * 2 - now * 3.5);
      dy = wave * (14 + beat * 14);
      dx = Math.cos(ratio * Math.PI * 2 - now * 3.5) * (4 + beat * 4);
      rot = wave * 0.08;
      scale = 1 + Math.abs(wave) * 0.06 + beat * 0.08;
    }
    else if(genre === 'latin'){
      // ラテン: サルサの腰振り + 情熱的な回転
      const hip = Math.sin(now * Math.PI * 2.5) * (12 + beat * 10);
      dx = hip + Math.sin(now * 4 + i * 0.3) * 3;
      dy = Math.abs(Math.sin(now * 5)) * -(6 + beat * 6) + beat * 6;
      rot = Math.sin(now * 2.5) * 0.15;
      scale = 1 + beat * 0.12;
    }
    else if(genre === 'orchestra'){
      // オーケストラ: 指揮者のタクトのような、ゆったり優雅な上下動
      const swing = Math.sin(now * 1.2 + ratio * Math.PI);
      dy = swing * (10 + beat * 16);
      dx = Math.cos(now * 0.8 + i * 0.15) * (2 + beat * 4);
      rot = Math.sin(now * 0.6) * 0.04;
      scale = 1 + Math.abs(swing) * 0.04 + beat * 0.1;
    }
    else if(genre === 'jazz'){
      // JAZZ: スイング、シンコペーション、斜めの動き
      const swing = Math.sin(now * Math.PI * 1.8 + i * 0.3);
      const shuffle = ((now * 2) % 1) < 0.67 ? 1 : 0.5; // スイング比 2:1
      dx = swing * (6 + beat * 6) * shuffle;
      dy = Math.cos(now * 2.4 + i * 0.4) * (8 + beat * 6) * shuffle;
      rot = swing * 0.06;
      scale = 1 + beat * 0.09;
    }
    else if(genre === 'ethnic'){
      // 民族: 伝統的な円環運動、大地を踏むような力強い下動
      const phase = now * 1.8 + i * 0.35;
      dx = Math.cos(phase) * (5 + beat * 6);
      dy = Math.sin(phase * 2) * (4 + beat * 4) + Math.abs(Math.sin(now * 3)) * (4 + beat * 8);
      rot = Math.sin(phase) * 0.05;
      scale = 1 + beat * 0.1;
    }
    else if(genre === 'freestyle'){
      // フリースタイル: 全部混ぜた即興。文字ごとに違う動き
      const r1 = Math.sin(now * (2 + i * 0.2) + i);
      const r2 = Math.cos(now * (3 + i * 0.15));
      dx = r1 * (10 + beat * 10);
      dy = r2 * (12 + beat * 12);
      rot = r1 * r2 * 0.15;
      scale = 1 + Math.abs(r1 * r2) * 0.1 + beat * 0.1;
    }

    return { dx, dy, rot, scale };
  }

  // 1フレーム描画: 任意のジャンル × 任意のfade(0-1) で描く
  function renderDanceFrame(genre, now, energy, fade){
    ctx.clearRect(0, 0, CW, CH);

    // ビート: 音量変化を強めに反映 + 背景BPM(120)もミックス
    const simulatedBeat = 0.5 + 0.5 * Math.sin(now * 2 * Math.PI * 2);
    // 音量が高い時は音量支配、無音時はBPM模擬
    const beat = energy > 0.05
      ? (energy * 0.85 + simulatedBeat * 0.15)
      : simulatedBeat * 0.35;

    const fs = calcFontSize(CW, CH);
    ctx.font = `900 ${fs}px 'Segoe UI',system-ui,sans-serif`;
    ctx.textAlign = 'left';
    ctx.textBaseline = 'middle';
    const textW = ctx.measureText(TEXT).width;
    const leftPad = 8;
    const baseY = CH / 2;

    const colors = DANCE_GENRE_COLORS[genre] || DANCE_GENRE_COLORS.freestyle;
    const gradShift = (now * (30 + energy * 40)) % textW;
    const grad = ctx.createLinearGradient(leftPad - gradShift, 0, leftPad - gradShift + textW, 0);
    colors.forEach((c, i) => grad.addColorStop(i / (colors.length - 1), c));

    ctx.save();
    ctx.globalAlpha = fade;
    ctx.shadowColor = colors[0];
    ctx.shadowBlur = 18 + beat * 22;

    const chars = TEXT.split('');
    let curX = leftPad;
    chars.forEach((ch, i) => {
      const chW = ctx.measureText(ch).width;
      const ratio = (curX + chW/2 - leftPad) / textW;
      const m = danceMotionForChar(genre, now, i, ratio, beat);
      ctx.save();
      ctx.translate(curX + chW/2 + m.dx, baseY + m.dy);
      ctx.rotate(m.rot);
      ctx.scale(m.scale, m.scale);
      ctx.fillStyle = grad;
      ctx.textAlign = 'center';
      ctx.fillText(ch, 0, 0);
      ctx.restore();
      curX += chW;
    });

    ctx.restore();

    // ジャンル名を左上に小さく表示
    ctx.save();
    ctx.globalAlpha = fade * 0.75;
    ctx.font = `700 ${Math.max(14, fs * 0.18)}px 'Segoe UI',system-ui,sans-serif`;
    ctx.textAlign = 'left';
    ctx.textBaseline = 'top';
    ctx.fillStyle = colors[0];
    ctx.shadowColor = 'rgba(0,0,0,0.5)';
    ctx.shadowBlur = 8;
    ctx.fillText(DANCE_GENRE_NAMES[genre] || genre, 12, 10);
    ctx.restore();
  }

  // AI風ジャンル判定: 音量のアップダウンパターンだけで推定
  // 履歴を記録して変化パターンから推測
  const _energyHistory = [];
  const _ENERGY_HIST_MAX = 60; // 約2秒分 (30fps想定)

  function detectGenreFromEnergy(now, energy){
    // 音量履歴を蓄積
    _energyHistory.push({ t: now, e: energy });
    while(_energyHistory.length > _ENERGY_HIST_MAX){ _energyHistory.shift(); }

    // 最低1秒分は溜めないと判定困難
    if(_energyHistory.length < 20){
      return detectGenreFromEnergy._current || 'freestyle';
    }

    // 特徴量を計算
    const values = _energyHistory.map(h => h.e);
    const avg = values.reduce((a, b) => a + b, 0) / values.length;
    const max = Math.max(...values);
    const min = Math.min(...values);
    const range = max - min;
    // 変化率（隣接差分の平均絶対値）
    let diffSum = 0;
    for(let i = 1; i < values.length; i++){ diffSum += Math.abs(values[i] - values[i-1]); }
    const volatility = diffSum / (values.length - 1);
    // ピーク数（極大値）
    let peaks = 0;
    for(let i = 2; i < values.length - 2; i++){
      if(values[i] > values[i-1] && values[i] > values[i+1] && values[i] > avg * 1.15) peaks++;
    }

    // === ジャンル推定ルール ===
    // volatility: 微妙 <0.02, 中 0.02-0.05, 大 >0.05
    // avg: 静か <0.15, 中 0.15-0.35, 大 >0.35
    // peaks: 少 <3, 中 3-6, 多 >6
    let genre;

    if(avg < 0.05){
      // ほぼ無音 → フリースタイル or JAZZ
      genre = peaks > 0 ? 'jazz' : 'freestyle';
    }
    else if(volatility > 0.06 && peaks > 5){
      // 激しく上下動 → HIPHOP
      genre = 'hiphop';
    }
    else if(volatility > 0.04 && avg > 0.25){
      // 中程度の上下動 + 大音量 → ラテン or K-POP
      genre = peaks > 4 ? 'latin' : 'kpop';
    }
    else if(volatility < 0.02 && avg > 0.3){
      // 一定して高い音量 → オーケストラ
      genre = 'orchestra';
    }
    else if(volatility < 0.015){
      // 非常に滑らか → JAZZ
      genre = 'jazz';
    }
    else if(range > 0.35){
      // ダイナミックレンジ広い → 歌舞伎(静→動) or 民族
      genre = peaks > 3 ? 'ethnic' : 'kabuki';
    }
    else if(peaks > 4){
      // リズミカル → インド
      genre = 'india';
    }
    else if(avg < 0.12){
      // 控えめ → エジプト
      genre = 'egypt';
    }
    else {
      // デフォルト → K-POP
      genre = 'kpop';
    }

    // ヒステリシス: 前回と違うジャンルに変わる場合、直近の判定と違っていたら更新
    // 頻繁な切替を避けるため最低2秒は維持
    const prev = detectGenreFromEnergy._current;
    const lastSwitch = detectGenreFromEnergy._lastSwitchTime || 0;
    if(prev !== genre && (now - lastSwitch) >= 2){
      detectGenreFromEnergy._current = genre;
      detectGenreFromEnergy._lastSwitchTime = now;
    }
    return detectGenreFromEnergy._current || genre;
  }

  // =============================================
  // メインアニメーションループ
  // =============================================
  function animate(){
    requestAnimationFrame(animate);
    if(!CW || !CH) return;

    const energy = ytEnergy;
    const now = performance.now() / 1000;
    const mode = logoMode;

    // ---- スクロールモード ----
    if(mode === 'scroll'){
      drawTextGradient(now, null);
      return;
    }

    // ---- Dance モード (6ジャンル固定ローテーション) ----
    // YouTube音量変化(ytEnergy)をリズム模擬に利用
    // ジャンル: 歌舞伎 → エジプト → インド → HIPHOP → K-POP → ラテン
    if(mode === 'dance'){
      const GENRES = ['kabuki', 'egypt', 'india', 'hiphop', 'kpop', 'latin'];
      const GENRE_DURATION = 8;
      const danceStart = animate._danceStart || (animate._danceStart = now);
      const elapsed = now - danceStart;
      const genreIdx = Math.floor(elapsed / GENRE_DURATION) % GENRES.length;
      const genre = GENRES[genreIdx];
      const phaseInGenre = (elapsed % GENRE_DURATION) / GENRE_DURATION;
      const fade = phaseInGenre < 0.15 ? phaseInGenre / 0.15
                 : phaseInGenre > 0.85 ? (1 - phaseInGenre) / 0.15 : 1;
      renderDanceFrame(genre, now, energy, fade);
      return;
    }

    // ---- Dance Fixed モード (ユーザー選択ジャンルを固定再生) ----
    if(mode === 'danceFixed'){
      const genre = window.danceFixedGenre || 'kabuki';
      renderDanceFrame(genre, now, energy, 1);
      return;
    }

    // ---- Dance AI モード (音量変化パターンから自動判定) ----
    if(mode === 'danceAI'){
      const genre = detectGenreFromEnergy(now, energy);
      // ジャンル切替時のフェード効果
      const switchTime = detectGenreFromEnergy._lastSwitchTime || 0;
      const timeSinceSwitch = now - switchTime;
      const fade = timeSinceSwitch < 0.6 ? Math.min(1, timeSinceSwitch / 0.6) : 1;
      renderDanceFrame(genre, now, energy, fade);
      return;
    }

    // ---- 波モード ----
    if(mode === 'wave'){
      // サイクルなし — 他のボタンを押すまで常に波アニメーション継続
      ctx.clearRect(0, 0, CW, CH);

      const waveAmpX = 22 + energy * 28;

      // === ロゴテキスト：各文字をY方向に波打たせ、波が右→左・左→右と流れる ===
      const fs = calcFontSize(CW, CH);
      ctx.font = `900 ${fs}px 'Segoe UI',system-ui,sans-serif`;
      ctx.textAlign = 'left';
      ctx.textBaseline = 'middle';
      const textW = ctx.measureText(TEXT).width;
      const leftPad = 8;
      const baseY = CH * 0.68;

      // スクロールグラデーション
      const gradShift = (now * GRAD_SPEED / 360 * textW * 1.5) % textW;
      const gx0 = leftPad - gradShift;
      const gx1 = gx0 + textW * 1.5;
      const grad = ctx.createLinearGradient(gx0, 0, gx1, 0);
      const stops = [
        [0,    '#a855f7'],[0.08,'#3b82f6'],[0.20,'#22d3ee'],
        [0.32, '#22c55e'],[0.45,'#facc15'],[0.57,'#f97316'],
        [0.68, '#ef4444'],[0.80,'#ec4899'],[0.90,'#a855f7'],[1.00,'#3b82f6'],
      ];
      stops.forEach(([s,c]) => grad.addColorStop(s,c));

      // 主波: sin(ratio*2.5π − now*2.8) → 右から左へ進む
      // 副波: sin(ratio*4.5π + now*1.9) → 左から右へ進む
      // 主波が支配的（0.7 vs 0.3）なので「右から左」が基調
      const chars = TEXT.split('');
      let curX = leftPad;
      chars.forEach((ch) => {
        const chW = ctx.measureText(ch).width;
        const ratio = (curX + chW/2 - leftPad) / textW;
        const dy = Math.sin(ratio * Math.PI * 2.5 - now * 2.8) * waveAmpX * 0.7
                 + Math.sin(ratio * Math.PI * 4.5 + now * 1.9) * waveAmpX * 0.3;
        ctx.save();
        ctx.shadowColor = 'rgba(168,85,247,0.55)';
        ctx.shadowBlur = 16;
        ctx.fillStyle = grad;
        ctx.fillText(ch, curX, baseY + dy);
        ctx.restore();
        curX += chW;
      });

      // === 波の進行方向で船のヨー角をゆっくり切り替える ===
      const ratio05 = 0.5;
      const v1 = -2.8 * Math.cos(ratio05 * Math.PI * 2.5 - now * 2.8) * waveAmpX * 0.7;
      const v2 =  1.9 * Math.cos(ratio05 * Math.PI * 4.5 + now * 1.9) * waveAmpX * 0.3;
      const netV = v1 + v2;
      // 目標ヨー角: 左向き=75°、右向き=-75° （正面0°/後ろ180° を避ける）
      const targetYaw = netV < 0 ? 75 : -75;
      // lerp: 0.001 ≒ 約1000フレーム(約16秒)かけて切り替わる（前回の4倍以上遅い）
      shipYawDeg += (targetYaw - shipYawDeg) * 0.001;

      drawSailingShip(ctx, now, CW, CH, 1, shipYawDeg);

      return;
    }

    // ---- パーティクルモード（爆発・オービット）----
    if(!particles.length) return;
    updateCycle(now, mode);
    const isResting = cycleSubPhase === 'rest';
    const restT = isResting ? Math.min(1,(now-cycleStart)/REST_SEC) : 0;
    // 収束スプリング: REST_SEC の前半4割でゆっくり戻り、残りは静止維持
    const returnProgress = Math.min(1, restT / 0.4);
    const spring = isResting
      ? REFORM_SPEED + returnProgress * REFORM_SPEED * 2
      : REFORM_SPEED;

    ctx.clearRect(0, 0, CW, CH);

    if(mode === 'explode'){
      if(isResting){
        particles.forEach(p => {
          p.vx = p.vx*0.80 + (p.tx-p.x)*spring;
          p.vy = p.vy*0.80 + (p.ty-p.y)*spring;
          p.x += p.vx; p.y += p.vy;
        });
      } else if(exploding){
        explodeTimer++;
        particles.forEach(p => {
          p.x += p.ex*(1+energy*2.5); p.y += p.ey*(1+energy*2.5);
          p.ex *= 0.91; p.ey *= 0.91; p.ey += 0.28;
        });
        if(explodeTimer > EXPLODE_HOLD) exploding = false;
      } else {
        // 爆発後→元位置へ収束
        particles.forEach(p => {
          p.vx = p.vx*0.80 + (p.tx-p.x)*REFORM_SPEED;
          p.vy = p.vy*0.80 + (p.ty-p.y)*REFORM_SPEED;
          p.x += p.vx; p.y += p.vy;
        });
      }

    } else if(mode === 'orbit'){
      // 音量連動: 音量が上がると軌道半径と回転速度が増加
      const orbitAmp = 1 + energy * 1.5;
      const orbitSpeed = 1 + energy * 0.8;
      particles.forEach(p => {
        let tx = p.tx, ty = p.ty;
        if(!isResting){
          // effectフェーズ: 元位置を中心に大きく軌道を描く
          tx += 20 * orbitAmp * Math.cos(now * 1.6 * orbitSpeed + p.phase);
          ty += 14 * orbitAmp * Math.sin(now * 1.6 * orbitSpeed + p.phaseY);
        }
        const sp = isResting ? spring : 0.08;
        const damp = 0.78;
        p.vx = p.vx*damp + (tx-p.x)*sp;
        p.vy = p.vy*damp + (ty-p.y)*sp;
        p.x += p.vx; p.y += p.vy;
      });
    }

    // パーティクル描画
    particles.forEach(p => {
      const col = particleColor(p, now, CW);
      ctx.shadowColor = col;
      ctx.shadowBlur = isResting ? 3 : 7;
      ctx.fillStyle = col;
      ctx.globalAlpha = 0.93;
      ctx.beginPath();
      ctx.arc(p.x, p.y, p.size, 0, Math.PI*2);
      ctx.fill();
      ctx.globalAlpha = 1;
      ctx.shadowBlur = 0;
    });
  }

  window.addEventListener('resize', resize);
  setTimeout(()=>{ resize(); animate(); }, 80);

  _triggerExplodeFn = ()=>{
    exploding = false; explodeTimer = 0; triggerExplode();
    cycleSubPhase = 'effect'; cycleStart = performance.now()/1000;
  };
  _resetCycleFn = resetCycle;
}

} // end if(!isTop)

// ========================
// YouTube操作パネル CLOSE / OPEN
// ========================
(function(){
  var panel    = document.getElementById('ytBgVolumeWrap');
  var closeBtn = document.getElementById('ytPanelClose');
  var openBtn  = document.getElementById('ytPanelOpen');
  if(!panel || !closeBtn || !openBtn) return;
  closeBtn.addEventListener('click', function(){
    panel.style.display = 'none';
    openBtn.style.display = 'block';
  });
  openBtn.addEventListener('click', function(){
    panel.style.display = '';
    openBtn.style.display = 'none';
    // パネル再表示時にもCLOSEボタンが確実に見えるよう自動短縮を再実行
    if (typeof autoFitSeriesButtons === 'function') {
      setTimeout(autoFitSeriesButtons, 30);
    }
  });
})();
</script>



<style>

/* =========================================================
   MIXLIST FULL COPY VIEW
   言語カード＆/top 要約ページのみ全文コピー表示
========================================================= */

.mixlist-fulltext-copy{
  margin:28px 0;
  padding:22px;
  border-radius:18px;
  background:rgba(0,0,0,0.18);
  line-height:2;
  overflow-wrap:break-word;
}

.mixlist-fulltext-copy h2{
  font-size:2rem;
  margin-bottom:18px;
}

.mixlist-fulltext-copy .full-en,
.mixlist-fulltext-copy .full-ja{
  margin-bottom:30px;
  padding:18px;
  border-radius:14px;
  background:rgba(255,255,255,0.08);
  white-space:pre-wrap;
}

@media (max-width:768px){

  .mixlist-fulltext-copy h2{
    font-size:1.45rem;
  }

}

</style>

<script>
document.addEventListener('DOMContentLoaded', function(){

  const url = new URL(location.href);

  // mixlistページのみ
  if(!url.searchParams.get('mixlist')){
    return;
  }

  // ルートページは対象外
  if(!url.searchParams.get('lang')){
    return;
  }

  // 元のカード群から英語と日本語を取得
  const enBlocks = document.querySelectorAll(
    '.card-en, .lang-en, [data-lang="en"]'
  );

  const jaBlocks = document.querySelectorAll(
    '.card-ja, .lang-ja, [data-lang="ja"]'
  );

  let enText = '';
  let jaText = '';

  enBlocks.forEach(el=>{
    const t = el.innerText.trim();
    if(t.length > 40){
      enText += "\n\n" + t;
    }
  });

  jaBlocks.forEach(el=>{
    const t = el.innerText.trim();
    if(t.length > 20){
      jaText += "\n\n" + t;
    }
  });

  // 引用だけではなく全文コピー表示
  const wrap = document.createElement('div');
  wrap.className = 'mixlist-fulltext-copy';

  wrap.innerHTML = `
    <h2>FULL TEXT COPY VIEW</h2>

    <div class="full-en">
      <h3>English Full Text</h3>
      <div>${escapeHtml(enText)}</div>
    </div>

    <div class="full-ja">
      <h3>日本語全文</h3>
      <div>${escapeHtml(jaText)}</div>
    </div>
  `;

  // main-contentの下へ追加
  const target =
    document.querySelector('.main-content') ||
    document.querySelector('main') ||
    document.body;

  target.appendChild(wrap);

});

function escapeHtml(text){

  const div = document.createElement('div');
  div.textContent = text;
  return div.innerHTML;

}
</script>


<style>

/* =========================================================
   JAPANESE FULLTEXT LEFT PADDING BUG FIX
========================================================= */

.mixlist-fulltext-copy{
  padding-left:28px !important;
  padding-right:28px !important;
  box-sizing:border-box !important;
}

.mixlist-fulltext-copy .full-ja{
  margin-left:18px !important;
  margin-right:18px !important;
  padding-left:26px !important;
  padding-right:26px !important;
  box-sizing:border-box !important;
  width:calc(100% - 36px) !important;
}

.mixlist-fulltext-copy .full-ja div{
  padding-left:10px !important;
  padding-right:10px !important;
}

@media (max-width:768px){

  .mixlist-fulltext-copy{
    padding-left:14px !important;
    padding-right:14px !important;
  }

  .mixlist-fulltext-copy .full-ja{
    margin-left:8px !important;
    margin-right:8px !important;
    padding-left:16px !important;
    padding-right:16px !important;
    width:calc(100% - 16px) !important;
  }

}

</style>

</body>
</html>
<?php exit; endif; ?>
<?php if ($is_translate_mode && $show_loading): ?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Loading... | 読み込み中 | 로딩 중 | <?=htmlspecialchars($lang)?></title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
html,body{height:100%}
body{
  background:linear-gradient(135deg,#001a3d 0%,#003366 50%,#0056b3 100%);
  color:#fff;
  font-family:'Helvetica Neue',Arial,'Hiragino Kaku Gothic ProN',sans-serif;
  display:flex;align-items:center;justify-content:center;
  min-height:100vh;
  padding:2rem 1rem;
}
.loader-wrap{
  text-align:center;
  max-width:500px;
  width:100%;
}
.spinner{
  width:80px;height:80px;
  margin:0 auto 2rem;
  border:6px solid rgba(255,255,255,.2);
  border-top-color:#22d3ee;
  border-radius:50%;
  animation:spin 1s linear infinite;
}
@keyframes spin{to{transform:rotate(360deg)}}
.progress-wrap{
  width:100%;
  max-width:400px;
  margin:1.5rem auto 1rem;
  height:14px;
  background:rgba(255,255,255,.15);
  border-radius:7px;
  overflow:hidden;
  box-shadow:inset 0 2px 4px rgba(0,0,0,.2);
}
.progress-bar{
  height:100%;
  background:linear-gradient(90deg,#22d3ee,#06b6d4);
  border-radius:7px;
  transition:width .3s ease;
  box-shadow:0 0 10px rgba(34,211,238,.5);
}
.msg-block{
  margin:1rem 0;
  line-height:1.7;
}
.msg-ja{font-size:1.1rem;font-weight:600;color:#fff}
.msg-en{font-size:1rem;color:#cbd5e1;margin-top:.3rem}
.msg-other{font-size:1rem;color:#94a3b8;margin-top:.3rem}
.lang-tag{
  display:inline-block;
  font-size:.7rem;
  padding:.15rem .5rem;
  background:rgba(34,211,238,.2);
  color:#22d3ee;
  border-radius:4px;
  margin-right:.4rem;
  font-weight:700;
  letter-spacing:.05em;
}
.progress-text{
  font-size:.85rem;
  color:#94a3b8;
  margin-top:.5rem;
  font-family:ui-monospace,monospace;
}
.title-main{
  font-size:1.4rem;
  font-weight:800;
  margin-bottom:1rem;
  color:#22d3ee;
  letter-spacing:.04em;
}
.note{
  font-size:.75rem;
  color:#64748b;
  margin-top:1.5rem;
  line-height:1.6;
}
</style>
</head>
<body>

<div class="loader-wrap">
  <div class="spinner"></div>

  <div class="title-main">AUDIOCAFE</div>

  <div class="msg-block">
    <div class="msg-ja"><span class="lang-tag">JP</span>初回と24時間以後は、キャッシュが効きませんので、読み込み解析に約30秒間を必要と致します。少々お待ちください。</div>
  </div>

  <div class="msg-block">
    <div class="msg-en"><span class="lang-tag">EN</span>On the first visit and after 24 hours, the cache expires, so it takes about 30 seconds to load and analyze. Please wait a moment.</div>
  </div>

  <div class="msg-block" id="msg-other">
    <!-- 選択言語のメッセージをJSで挿入 -->
  </div>

  <div class="progress-wrap">
    <div class="progress-bar" id="progress-bar" style="width:0%"></div>
  </div>
  <div class="progress-text" id="progress-text">0%</div>

  <div class="note">
    Preparing translated content...<br>
    翻訳コンテンツを準備しています
  </div>
</div>

<script>
// ============================================================
// 選択言語でのメッセージ表示
// MyMemory無料翻訳API (認証不要、1日あたり5000文字まで) を利用
// キャッシュを使って2回目以降は即表示
// ============================================================
(function(){
  var lang = <?=json_encode($lang)?>;
  var sourceText = '初回と24時間以後は、キャッシュが効きませんので、読み込み解析に約30秒間を必要と致します。少々お待ちください。';
  var cacheKey = 'ac_loading_msg_' + lang;
  var el = document.getElementById('msg-other');

  if(!el || !lang || lang === 'ja' || lang === 'en') return;

  function render(translated){
    el.innerHTML = '<div class="msg-other"><span class="lang-tag">' +
      lang.toUpperCase() + '</span>' + translated + '</div>';
  }

  // キャッシュチェック
  var cached = null;
  try { cached = localStorage.getItem(cacheKey); } catch(e){}
  if(cached){
    render(cached);
    return;
  }

  // 仮表示 (翻訳取得中)
  el.innerHTML = '<div class="msg-other"><span class="lang-tag">' +
    lang.toUpperCase() + '</span>...</div>';

  // MyMemory API で翻訳取得
  var apiUrl = 'https://api.mymemory.translated.net/get?q=' +
    encodeURIComponent(sourceText) + '&langpair=ja|' + encodeURIComponent(lang);

  fetch(apiUrl)
    .then(function(r){ return r.json(); })
    .then(function(data){
      if(data && data.responseData && data.responseData.translatedText){
        var t = data.responseData.translatedText;
        render(t);
        try { localStorage.setItem(cacheKey, t); } catch(e){}
      }
    })
    .catch(function(){
      // 失敗時は英語メッセージを流用
      el.innerHTML = '<div class="msg-other"><span class="lang-tag">' +
        lang.toUpperCase() + '</span>Please wait about 30 seconds...</div>';
    });
})();

// ============================================================
// プログレスバー (擬似: 30秒で100%に近づく)
// ============================================================
(function(){
  var bar = document.getElementById('progress-bar');
  var txt = document.getElementById('progress-text');
  var start = Date.now();
  var duration = 30000; // 30秒
  var tick = setInterval(function(){
    var elapsed = Date.now() - start;
    // 漸近的に100%に近づく (30秒で95%)
    var pct = Math.min(95, (elapsed / duration) * 95);
    bar.style.width = pct.toFixed(1) + '%';
    txt.textContent = Math.floor(pct) + '%';
    if (elapsed > duration * 2) clearInterval(tick);
  }, 200);
})();

// ============================================================
// 実際のビルド処理: 裏で同じURLに ?build=1 を付けてfetch
// 完了したら ?lang=XX にリダイレクト (キャッシュが作られているので即表示)
// ============================================================
(function(){
  var buildUrl = location.pathname + '?lang=<?=rawurlencode($lang)?>&build=1';
  var finalUrl = location.pathname + '?lang=<?=rawurlencode($lang)?>';

  fetch(buildUrl, { credentials: 'same-origin' })
    .then(function(r){ return r.text(); })
    .catch(function(){})
    .finally(function(){
      // プログレスバーを100%にしてから遷移
      var bar = document.getElementById('progress-bar');
      var txt = document.getElementById('progress-text');
      if(bar) bar.style.width = '100%';
      if(txt) txt.textContent = '100%';
      setTimeout(function(){
        location.replace(finalUrl);
      }, 400);
    });
})();
</script>

</body>
</html>
<?php exit; endif; ?>

<?php // 以下は ?lang=ja か ?lang=XX(他言語) のとき表示 ?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>audiocafe.tokyo | 海水が原料の核融合発電。山間ダム発電。AIデーターセンター＆AWS＆NTT WEB ARENAの融合。輸出入・貿易商社</title>
<link rel="icon" href="/images/audiocafe-logo-wordmark.svg" type="image/svg+xml">
<style>
html,body{margin:0;padding:0;height:100%}
body{font-family:'Helvetica Neue',Arial,'Hiragino Kaku Gothic ProN','Hiragino Sans',Meiryo,sans-serif;color:#333;line-height:1.6}
a{text-decoration:none;color:inherit}
ul{list-style:none;padding:0}
:root{--navy:#003366;--blue:#0056b3;--white:#ffffff;--light-gray:#f4f4f4}
header{background:var(--white);padding:20px 5%;display:flex;justify-content:space-between;align-items:center;border-bottom:3px solid var(--navy)}
.logo{font-size:clamp(2rem,6vw,4rem);font-weight:bold;color:var(--navy)}
.logo-mark{text-decoration:none;display:inline-block}
.logo-text--audiocafe{display:inline-block;font-size:clamp(1.6rem,5vw,3rem);font-weight:900;letter-spacing:-.02em;background:linear-gradient(90deg,#6366f1 0%,#2563eb 10%,#22c55e 20%,#84cc16 30%,#facc15 40%,#f97316 50%,#ff1493 60%,#ef4444 70%,#c026d3 80%,#7c3aed 90%,#6366f1 100%);background-size:400% 100%;animation:acLogoGrad 20s ease-in-out infinite;-webkit-background-clip:text;background-clip:text;color:transparent}
@keyframes acLogoGrad{0%{background-position:0% 50%}100%{background-position:100% 50%}}
.ac-site-logo{display:block;height:clamp(2rem,6vw,3.5rem);width:auto;max-width:min(100%,28rem)}
nav ul{display:flex;gap:20px}
nav a{font-weight:bold;color:var(--navy)}
nav a:hover{color:var(--blue)}
.hero{background:var(--navy);color:var(--white);padding:100px 5%;text-align:center}
.hero h1{font-size:40px;margin-bottom:10px}
.hero p{font-size:18px}
section{padding:60px 5%}
h2{text-align:center;color:var(--navy);font-size:32px;margin-bottom:40px;position:relative}
h2::after{content:'';width:60px;height:3px;background:var(--blue);position:absolute;bottom:-10px;left:50%;transform:translateX(-50%)}
.features{display:flex;gap:30px;justify-content:space-between;flex-wrap:wrap}
.feature-item{background:var(--white);padding:30px;flex:1;min-width:240px;text-align:center;border:1px solid #ddd;border-radius:5px}
.feature-item h3{color:var(--blue)}
.products{background:var(--light-gray)}
.product-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:20px}
.product-item{background:var(--white);padding:20px;text-align:center;border-radius:5px;box-shadow:0 2px 5px rgba(0,0,0,0.1)}
footer{background:var(--navy);color:var(--white);text-align:center;padding:30px 5%;margin-top:40px}
.copyright{font-size:14px;margin-top:20px}
.fullscreen-image{width:100vw;height:min(56.25vw,100vh);display:block;object-fit:contain;object-position:center;background:#000}
img.fullscreen-image:first-of-type{width:80vw;max-width:100%;margin-left:auto;margin-right:auto}
.fullscreen-image.portrait{height:100vh;width:100vw;object-fit:contain}

/* 言語切替バー */
.ac-lang-bar{position:sticky;top:0;z-index:100;background:#003366;padding:.55rem 1rem;display:flex;align-items:center;gap:.75rem;flex-wrap:wrap;box-shadow:0 2px 8px rgba(0,0,0,.3)}
.ac-lang-bar a{color:#22d3ee;text-decoration:none;font-weight:700;font-size:.85rem}
.ac-lang-bar a:hover{text-decoration:underline}
.ac-lang-bar .ac-cur{color:#fff;font-weight:800;margin-left:auto;font-size:.78rem}

<?php if ($is_translate_mode): ?>
/* Google翻訳UI非表示 */
.goog-te-gadget{font-size:0!important;color:transparent!important}
.goog-te-gadget a{display:none!important}
.goog-te-banner-frame{display:none!important}
body{top:0!important}
#google_translate_element{position:fixed;left:-10000px;top:-10000px;opacity:0;pointer-events:none}

/* LIST */
#ac-lists-section{background:#f8fafc;padding:2rem 1rem;border-top:4px solid #0056b3}
#ac-lists-root{max-width:1200px;margin:0 auto}
.ac-list-header{font-size:1.05rem;font-weight:800;color:#003366;padding:.8rem 1rem;margin:1.5rem 0 .75rem;border-left:5px solid #0056b3;background:#fff;border-radius:6px;box-shadow:0 1px 3px rgba(0,0,0,.06)}
.ac-list-header:first-child{margin-top:0}
.ac-list-header .ac-count{font-size:.72rem;font-weight:600;color:#64748b;margin-left:.5rem}
#ac-list-translate{background:#fff;border-radius:8px;padding:.5rem 0;box-shadow:0 1px 3px rgba(0,0,0,.05)}
.ac-item{padding:.65rem 1.1rem;border-bottom:1px solid #eef2f7;font-size:.9rem;line-height:1.55}
.ac-item:last-child{border-bottom:none}
.ac-item a{color:#0056b3;text-decoration:none;word-break:break-word}
.ac-item a:hover{text-decoration:underline;color:#003366}
#ac-list-videos{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:.9rem}
.ac-video-card{background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.08);cursor:pointer;display:flex;flex-direction:column;transition:transform .18s,box-shadow .18s}
.ac-video-card:hover{transform:translateY(-2px);box-shadow:0 6px 18px rgba(0,0,0,.12)}
.ac-video-thumb{width:100%;aspect-ratio:16/9;background:#000 center/cover no-repeat;position:relative;display:flex;align-items:center;justify-content:center}
.ac-video-thumb::before{content:'';position:absolute;inset:0;background:linear-gradient(180deg,rgba(0,0,0,0) 60%,rgba(0,0,0,.45));pointer-events:none}
.ac-play-icon{position:relative;z-index:1;width:52px;height:52px;border-radius:50%;background:rgba(255,0,0,.9);display:flex;align-items:center;justify-content:center;box-shadow:0 4px 14px rgba(0,0,0,.4)}
.ac-play-icon::after{content:'';border-style:solid;border-width:8px 0 8px 14px;border-color:transparent transparent transparent #fff;margin-left:3px}
.ac-source-badge{position:absolute;top:.5rem;left:.5rem;z-index:2;font-size:.62rem;font-weight:700;padding:.15rem .45rem;border-radius:4px;background:rgba(0,0,0,.7);color:#fff;letter-spacing:.05em}
.ac-video-meta{padding:.7rem .85rem .85rem;flex:1;display:flex;flex-direction:column;gap:.35rem}
.ac-video-title{font-size:.87rem;font-weight:700;line-height:1.4;color:#0f172a;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
.ac-video-url{font-size:.66rem;color:#64748b;word-break:break-all;font-family:ui-monospace,'SF Mono',Menlo,monospace;display:-webkit-box;-webkit-line-clamp:1;-webkit-box-orient:vertical;overflow:hidden}
.ac-video-actions{display:flex;gap:.4rem;margin-top:.4rem}
.ac-video-actions button{flex:1;font-size:.7rem;font-weight:700;padding:.38rem .5rem;border:1px solid #cbd5e1;background:#f1f5f9;color:#0f172a;border-radius:6px;cursor:pointer;transition:all .15s}
.ac-video-actions button:hover{background:#0056b3;color:#fff;border-color:#0056b3}
#ac-list-photos{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:.6rem}
.ac-photo-card{background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 1px 4px rgba(0,0,0,.08);cursor:pointer;transition:transform .15s}
.ac-photo-card:hover{transform:scale(1.02)}
.ac-photo-card img{width:100%;height:auto;display:block}
.ac-photo-caption{padding:.45rem .6rem;font-size:.72rem;color:#475569;word-break:break-all;border-top:1px solid #eef2f7}
.ac-empty{padding:1.5rem 1rem;text-align:center;color:#94a3b8;font-size:.9rem;background:#fff;border-radius:8px;border:1px dashed #cbd5e1}
/* ミックスリスト */
#ac-mixlist-section{background:#f0f4ff;padding:2rem 1rem;border-top:4px solid #7c3aed}
#ac-mixlist-root{max-width:1200px;margin:0 auto}
.ac-mix-group{margin-bottom:2.5rem;background:#fff;border-radius:10px;box-shadow:0 1px 4px rgba(0,0,0,.07);overflow:hidden}
.ac-mix-group-title{font-size:1rem;font-weight:800;color:#fff;background:#003366;padding:.75rem 1.2rem;margin:0;letter-spacing:.03em;border-left:5px solid #7c3aed}
.ac-mix-group-title span{font-size:.75rem;font-weight:500;opacity:.8;margin-left:.6rem}
.ac-mix-item{padding:.8rem 1.2rem;border-bottom:1px solid #eef2f7;font-size:.9rem;line-height:1.65;color:#1e293b}
.ac-mix-item:last-child{border-bottom:none}
.ac-mix-item-en{color:#1e40af;margin-bottom:.3rem}
.ac-mix-item-ja{color:#475569;font-size:.85rem}
/* 言語カード全文表示（左右に余白付き） */
.ac-mix-item--full{padding:1.4rem 2.2rem}
.ac-mix-item-fulltext{white-space:pre-wrap;word-break:break-word;overflow-wrap:anywhere;line-height:1.85;padding-left:1.2rem;padding-right:1.2rem}
.ac-mix-item-fulltext-en{color:#1e40af;font-size:.92rem;margin-bottom:.6rem}
.ac-mix-item-fulltext-ja{color:#374151;font-size:.9rem}
/* 長文の縦スクロール（ルートの言語カードと同じ挙動を復活） */
.ac-mix-item-scroll{
  max-height:16rem;
  overflow-y:auto;
  -webkit-overflow-scrolling:touch;
  overscroll-behavior:contain;
  padding-top:.55rem;
  padding-bottom:.55rem;
  margin-top:.35rem;
  border-radius:.45rem;
  background:#f8fafc;
  border:1px solid #e2e8f0;
}
.ac-mix-item-scroll::-webkit-scrollbar{width:8px}
.ac-mix-item-scroll::-webkit-scrollbar-thumb{background:#cbd5e1;border-radius:4px}
.ac-mix-item-scroll::-webkit-scrollbar-thumb:hover{background:#94a3b8}
.ac-mix-item-scroll::-webkit-scrollbar-track{background:transparent}
.ac-mix-item-flag-row{display:flex;align-items:center;gap:.55rem;margin-bottom:.7rem;padding-left:1.2rem;padding-right:1.2rem}
.ac-mix-item-flag-row img{width:38px;height:25px;object-fit:cover;border-radius:3px;box-shadow:0 1px 4px rgba(0,0,0,.18);flex-shrink:0}
.ac-mix-item-flag-label{font-size:.8rem;font-weight:800;color:#7c3aed;letter-spacing:.04em}
.ac-mix-item-label{font-size:.78rem;font-weight:800;color:#1e40af;letter-spacing:.04em;padding-left:1.2rem;padding-right:1.2rem;display:block;margin-bottom:.2rem}
.ac-mix-lang-sep{margin:.85rem 1.2rem .6rem;border:none;border-top:1px dashed #d1d5db}
.ac-mix-item-links{display:flex;flex-wrap:wrap;gap:.55rem;padding:.9rem 1.2rem .4rem}
.ac-mix-item-link-btn{display:inline-flex;align-items:center;gap:.35em;padding:.45rem 1rem;border-radius:8px;background:linear-gradient(135deg,#1e40af,#7c3aed);color:#fff;font-size:.82rem;font-weight:700;text-decoration:none;line-height:1.3;transition:opacity .18s,transform .12s}
.ac-mix-item-link-btn:hover{opacity:.85;transform:translateY(-1px)}
@media (max-width:768px){
  .ac-mix-item--full{padding:1.1rem 1rem}
  .ac-mix-item-fulltext{padding-left:.4rem;padding-right:.4rem}
  .ac-mix-item-flag-row{padding-left:.4rem;padding-right:.4rem}
  .ac-mix-item-label{padding-left:.4rem;padding-right:.4rem}
  .ac-mix-lang-sep{margin-left:.4rem;margin-right:.4rem}
  .ac-mix-item-scroll{max-height:13rem}
  .ac-mix-item-links{padding-left:.4rem;padding-right:.4rem}
  .ac-mix-item-link-btn{font-size:.78rem;padding:.4rem .8rem}
}
<?php endif; ?>
</style>
</head>
<body>
<?php $mlja = ($lang === 'ja'); ?>

<?php if ($is_translate_mode): ?>
<!-- Google翻訳マウントポイント -->
<div id="google_translate_element" aria-hidden="true"></div>
<?php endif; ?>

<!-- 言語切替バー -->
<div class="ac-lang-bar">
  <a href="./">🌐 言語選択に戻る</a>
  <span class="ac-cur">Lang: <?=htmlspecialchars($lang)?></span>
</div>

<script>
(function(){
  if(document.getElementById('ext-link-switch') && location.pathname.indexOf('/top') !== 0){
    try{
      var u = new URL(location.href);
      if(!u.searchParams.has('_ac_fixtop')){
        u.searchParams.set('_ac_fixtop','1');
        u.searchParams.set('_', String(Date.now()));
        location.replace(u.toString());
      }
    }catch(e){}
  }
})();
</script>


<?php if ($is_mixlist): ?>
<div id="root-back-link-wrap"
     style="
      position:relative;
      z-index:99999;
      padding-top:120px;
      padding-left:18px;
      margin-bottom:18px;
     ">

  <a href="https://audiocafe.tokyo/?google_translate=0"
     id="root-back-link"
     target="_top"
     rel="noopener"
     onclick="return forceRootHome(event);"
     style="
      display:inline-block;
      font-size:2.4em;
      font-weight:bold;
      line-height:1.6;
      text-decoration:none;
      color:#00ccff;
      background:rgba(0,0,0,0.78);
      padding:16px 24px;
      border-radius:18px;
      box-shadow:0 4px 18px rgba(0,0,0,0.35);
      position:relative;
      z-index:99999;
      <?= ($lang !== 'ja') ? 'margin-top:120px;' : 'margin-top:90px;' ?>
     ">

     ⬅ 言語選択前の https://audiocafe.tokyo ルートに戻る

  </a>

</div>

<script>
function forceRootHome(e){

  e.preventDefault();

  // Google Translate iframe対策
  try{
    if(window.location.hostname.indexOf('translate.goog') !== -1){
      window.top.location.href = 'https://audiocafe.tokyo/';
      return false;
    }
  }catch(err){}

  // 翻訳Cookie削除
  document.cookie = 'googtrans=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;';
  document.cookie = 'googtrans=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/; domain=.audiocafe.tokyo;';

  // 強制的に翻訳無しルートへ
  window.top.location.replace('https://audiocafe.tokyo/');

  return false;
}
</script>

<style>
@media (max-width:768px){

  #root-back-link-wrap{
    padding-top:140px !important;
    padding-left:12px !important;
  }

  #root-back-link{
    font-size:1.65em !important;
    line-height:1.7 !important;
  }

}
</style>
<?php endif; ?>


    </h2>

    <!-- 1. 全言語カード 全文（L[]から自動生成） -->
    <div class="ac-mix-group">
      <h3 class="ac-mix-group-title">
        <?php if ($mlja): ?>
          🌐 全言語カード 全文（L[]から自動生成・<?=count($SUMMARY_LIST)?>件）
        <?php else: ?>
          🌐 All Language Cards — Full Text (auto from L[], <?=count($SUMMARY_LIST)?> cards)
        <?php endif; ?>
      </h3>
      <?php
        // 国旗コード: L[]のfcフィールドを直接使用（自動生成済み）
        // aフィールドからのフォールバックマップも保持
        $FC_MAP_A = [
          'EGYPT'=>'eg','USA'=>'us','JAPAN'=>'jp','IRAN (Persian)'=>'ir',
          'IRAQ (Arabic)'=>'iq','RUSSIA'=>'ru','CHINA'=>'cn','KOREA'=>'kr',
          'TAIWAN'=>'tw','INDIA'=>'in','GERMANY'=>'de','FRANCE'=>'fr',
          'SPAIN'=>'es','ITALY'=>'it','PORTUGAL'=>'pt','NETHERLANDS'=>'nl',
          'POLAND'=>'pl','UKRAINE'=>'ua','TURKEY'=>'tr','INDONESIA'=>'id',
          'VIETNAM'=>'vn','THAILAND'=>'th','PHILIPPINES'=>'ph','MALAYSIA'=>'my',
          'MYANMAR'=>'mm','CAMBODIA'=>'kh','BANGLADESH'=>'bd','PAKISTAN'=>'pk',
          'SAUDI ARABIA'=>'sa','UAE'=>'ae','ISRAEL'=>'il','IRAQ'=>'iq',
          'IRAN'=>'ir','AFGHANISTAN'=>'af','NIGERIA'=>'ng','ETHIOPIA'=>'et',
          'KENYA'=>'ke','SOUTH AFRICA'=>'za','BRAZIL'=>'br','MEXICO'=>'mx',
          'ARGENTINA'=>'ar','COLOMBIA'=>'co','CANADA'=>'ca','AUSTRALIA'=>'au',
          'NZ'=>'nz','UK'=>'gb','SWEDEN'=>'se','NORWAY'=>'no','DENMARK'=>'dk',
          'FINLAND'=>'fi','CZECH'=>'cz','SLOVAKIA'=>'sk','HUNGARY'=>'hu',
          'ROMANIA'=>'ro','BULGARIA'=>'bg','GREECE'=>'gr','CROATIA'=>'hr',
          'SERBIA'=>'rs','ESTONIA'=>'ee','LATVIA'=>'lv','LITHUANIA'=>'lt',
          'AZERBAIJAN'=>'az','GEORGIA'=>'ge','ARMENIA'=>'am','KAZAKHSTAN'=>'kz',
          'UZBEKISTAN'=>'uz','MONGOLIA'=>'mn','NEPAL'=>'np','SRI LANKA'=>'lk',
          'HAWAII'=>'us','SAMOA'=>'ws','FIJI'=>'fj',
        ];
        foreach ($SUMMARY_LIST as $sm):
          // fcフィールドが自動生成されている場合はそれを優先、なければマップから取得
          $fc = (!empty($sm['fc']) && $sm['fc'] !== 'un') ? $sm['fc']
              : (isset($FC_MAP_A[$sm['a']]) ? $FC_MAP_A[$sm['a']] : 'un');
      ?>
        <div class="ac-mix-item ac-mix-item--full">
          <div class="ac-mix-item-flag-row">
            <img src="https://flagcdn.com/w80/<?=htmlspecialchars($fc)?>.png" alt="<?=htmlspecialchars($sm['a'])?>" loading="lazy">
            <span class="ac-mix-item-flag-label"><?=htmlspecialchars($sm['a'])?> [<?=htmlspecialchars($sm['g'])?>]</span>
          </div>
          <?php if (!empty($sm['title_en'])): ?>
            <span class="ac-mix-item-label">EN</span>
            <div class="ac-mix-item-scroll">
              <div class="ac-mix-item-fulltext ac-mix-item-fulltext-en"><?=nl2br(htmlspecialchars($sm['title_en']))?></div>
            </div>
          <?php endif; ?>
          <?php if (!empty($sm['title_en']) && !empty($sm['title_ja'])): ?>
            <hr class="ac-mix-lang-sep">
          <?php endif; ?>
          <?php if (!empty($sm['title_ja'])): ?>
            <span class="ac-mix-item-label" style="color:#7c3aed">JA / 日本語</span>
            <div class="ac-mix-item-scroll">
              <div class="ac-mix-item-fulltext ac-mix-item-fulltext-ja"><?=nl2br(htmlspecialchars($sm['title_ja']))?></div>
            </div>
          <?php endif; ?>
          <?php if (!empty($sm['links'])): ?>
            <div class="ac-mix-item-links">
              <?php foreach ($sm['links'] as $lk): ?>
                <a href="<?=htmlspecialchars($lk['href'])?>" target="_blank" rel="noopener noreferrer" class="ac-mix-item-link-btn">
                  🎬 <?=htmlspecialchars($lk['label'])?>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- 2. /top の全文章の要約 -->
    <div class="ac-mix-group">
      <h3 class="ac-mix-group-title">
        <?php if ($mlja): ?>
          📄 audiocafe.tokyo/top 全文章の要約
        <?php else: ?>
          📄 audiocafe.tokyo/top Summary
        <?php endif; ?>
      </h3>
      <div class="ac-mix-item">
        <?php if ($mlja): ?>
          <p style="margin:0 0 .8rem;line-height:1.7;color:#475569">
            /top ページには、がん治療法（体温の法則、40℃前後の温かいお風呂の効能）、
            YouTube 音楽プレイヤー（歌手シリーズ、AI ジャンル検出）、会社概要、
            多言語対応（130カ国語Google翻訳）などの包括的なコンテンツが含まれています。
          </p>
        <?php else: ?>
          <p style="margin:0 0 .8rem;line-height:1.7;color:#475569">
            The /top page contains comprehensive content including cancer treatment methods (body temperature principles, benefits of 40°C warm baths),
            YouTube music player (artist series, AI genre detection), company overview (Aeon Japan Corporation),
            multilingual support (130 languages via Google Translate), and more.
          </p>
        <?php endif; ?>
        <a href="https://audiocafe.tokyo/top/?lang=<?=rawurlencode($lang)?><?php if(!$mlja): ?>#translateto=<?=rawurlencode($lang)?><?php endif; ?>"
           target="_blank" rel="noopener noreferrer"
           style="color:#0056b3;font-weight:700;font-size:1rem">
          <?php if ($mlja): ?>▶ audiocafe.tokyo/top を開く<?php else: ?>▶ Open audiocafe.tokyo/top in <?=htmlspecialchars($lang)?><?php endif; ?>
        </a>
      </div>
    </div>

    <!-- 3. ルート翻訳リンク -->
    <div class="ac-mix-group">
      <h3 class="ac-mix-group-title">
        <?php if ($mlja): ?>
          🌐 audiocafe.tokyo 翻訳リンク（<?=count($lists['text_links'])?>件）
        <?php else: ?>
          🌐 audiocafe.tokyo Translation Links (<?=count($lists['text_links'])?> entries)
        <?php endif; ?>
      </h3>
      <div style="max-height:400px;overflow-y:auto">
        <?php foreach ($lists['text_links'] as $tl): ?>
          <div class="ac-mix-item">
            <a href="<?=htmlspecialchars($tl['url'])?>" target="_blank" rel="noopener noreferrer" style="color:#0056b3;text-decoration:none"><?=htmlspecialchars($tl['title'])?></a>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<!-- 3つのLIST -->
<section id="ac-lists-section">
  <div id="ac-lists-root">
    <h2 class="ac-list-header" lang="ja">📄 翻訳LIST <span class="ac-count" lang="ja">(<?=count($lists['text_links'])?>件)</span></h2>
    <?php if (empty($lists['text_links'])): ?>
      <div class="ac-empty" lang="ja">テキストリンクはありません</div>
    <?php else: ?>
      <div id="ac-list-translate" lang="ja">
        <?php foreach ($lists['text_links'] as $it): ?>
          <div class="ac-item" lang="ja"><a href="<?=htmlspecialchars($it['url'])?>" target="_blank" rel="noopener noreferrer" lang="ja"><?=htmlspecialchars($it['title'])?></a></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <h2 class="ac-list-header notranslate" translate="no">🎬 動画LIST <span class="ac-count">(<?=count($lists['video_links'])?>件・翻訳なし)</span></h2>
    <?php if (empty($lists['video_links'])): ?>
      <div class="ac-empty notranslate" translate="no">動画リンクはありません</div>
    <?php else: ?>
      <div id="ac-list-videos" class="notranslate" translate="no">
        <?php foreach ($lists['video_links'] as $it):
          $yt_id = extract_yt_id($it['url']);
          $thumb = $yt_id ? "https://i.ytimg.com/vi/{$yt_id}/hqdefault.jpg" : '';
          $src_n = source_name($it['url']);
        ?>
          <div class="ac-video-card" data-video-url="<?=htmlspecialchars($it['url'])?>" data-yt-id="<?=htmlspecialchars($yt_id ?: '')?>">
            <div class="ac-video-thumb"<?=$thumb?" style=\"background-image:url('".htmlspecialchars($thumb)."')\"":''?>>
              <span class="ac-source-badge"><?=htmlspecialchars($src_n)?></span>
              <div class="ac-play-icon"></div>
            </div>
            <div class="ac-video-meta">
              <div class="ac-video-title"><?=htmlspecialchars($it['title'])?></div>
              <div class="ac-video-url"><?=htmlspecialchars($it['url'])?></div>
              <div class="ac-video-actions">
                <button type="button" data-action="play">▶ 再生</button>
                <button type="button" data-action="copy">📋 URLコピー</button>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <h2 class="ac-list-header" lang="ja">🖼 写真LIST <span class="ac-count" lang="ja">(<?=count($lists['photos'])?>件)</span></h2>
    <?php if (empty($lists['photos'])): ?>
      <div class="ac-empty" lang="ja">写真はありません</div>
    <?php else: ?>
      <div id="ac-list-photos" class="notranslate" translate="no">
        <?php foreach ($lists['photos'] as $p): ?>
          <div class="ac-photo-card" data-photo-src="<?=htmlspecialchars($p['src'])?>">
            <img src="<?=htmlspecialchars($p['src'])?>" alt="<?=htmlspecialchars($p['alt'])?>" loading="lazy" referrerpolicy="no-referrer">
            <?php if ($p['alt']): ?>
              <div class="ac-photo-caption"><?=htmlspecialchars($p['alt'])?></div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<script>
// === Google翻訳 cookie 設定（他言語時のみ） =========================
(function(){
  "use strict";
  var lang = <?=json_encode($lang)?>;
  if(!lang || lang === 'ja') return;
  var expected = '/ja/' + lang;
  var m = document.cookie.match(/(?:^|;\s*)googtrans=([^;]+)/);
  var cur = m ? decodeURIComponent(m[1]) : '';
  var key = 'gtLoop_' + lang;
  if(cur !== expected){
    document.cookie = 'googtrans=' + expected + '; path=/';
    try{
      var host = location.hostname;
      var parts = host.split('.');
      if(parts.length > 1){
        document.cookie = 'googtrans=' + expected + '; path=/; domain=.' + parts.slice(-2).join('.');
      }
    }catch(e){}
    if(sessionStorage.getItem(key) !== '1'){
      sessionStorage.setItem(key, '1');
      location.reload();
      return;
    }
  } else {
    sessionStorage.removeItem(key);
  }
})();

// === Google翻訳ウィジェット初期化 ===================================
function googleTranslateElementInit(){
  new google.translate.TranslateElement({
    pageLanguage: 'ja',
    autoDisplay: false
  }, 'google_translate_element');
}

// === 動画LIST / 写真LIST / URLコピー ================================
(function(){
  var root = document.getElementById('ac-lists-root');
  if(!root) return;
  root.addEventListener('click', function(ev){
    var btn = ev.target.closest ? ev.target.closest('button[data-action]') : null;
    if(btn){
      ev.preventDefault(); ev.stopPropagation();
      var card = btn.closest('.ac-video-card'); if(!card) return;
      var url = card.getAttribute('data-video-url');
      if(btn.getAttribute('data-action') === 'play'){
        window.open(url, '_blank', 'noopener,noreferrer');
      } else { copyUrl(url, btn); }
      return;
    }
    var card2 = ev.target.closest ? ev.target.closest('.ac-video-card') : null;
    if(card2){
      var url2 = card2.getAttribute('data-video-url');
      if(url2) window.open(url2, '_blank', 'noopener,noreferrer');
      return;
    }
    var photo = ev.target.closest ? ev.target.closest('.ac-photo-card') : null;
    if(photo){
      var src = photo.getAttribute('data-photo-src');
      if(src) window.open(src, '_blank', 'noopener,noreferrer');
    }
  });
  function copyUrl(text, btn){
    var done = function(){
      var o = btn.textContent;
      btn.textContent = '✓ コピー済';
      btn.style.background='#10b981'; btn.style.color='#fff'; btn.style.borderColor='#10b981';
      setTimeout(function(){ btn.textContent=o; btn.style.background=''; btn.style.color=''; btn.style.borderColor=''; }, 1600);
    };
    if(navigator.clipboard && navigator.clipboard.writeText){
      navigator.clipboard.writeText(text).then(done, function(){ fb(text); done(); });
    } else { fb(text); done(); }
  }
  function fb(t){
    try{
      var ta=document.createElement('textarea');
      ta.value=t; ta.style.position='fixed'; ta.style.left='-9999px';
      document.body.appendChild(ta); ta.select();
      document.execCommand('copy');
      document.body.removeChild(ta);
    }catch(e){}
  }
  // YouTube oEmbedで正式タイトル
  var cards = document.querySelectorAll('.ac-video-card[data-yt-id]');
  cards.forEach(function(card){
    var ytId = card.getAttribute('data-yt-id');
    if(!ytId) return;
    var url = card.getAttribute('data-video-url');
    var titleEl = card.querySelector('.ac-video-title');
    if(!titleEl || !url) return;
    fetch('https://www.youtube.com/oembed?url=' + encodeURIComponent(url) + '&format=json')
      .then(function(r){ if(!r.ok) throw new Error(); return r.json(); })
      .then(function(data){ if(data && data.title) titleEl.textContent = data.title; })
      .catch(function(){});
  });
})();
</script>

<script src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>

<!-- ========================================================
     全リンクを Google翻訳プロキシ経由に書き換える (translate_mode)
     対象 : 通常のHTMLページ + PDF/テキスト/Word/Excel 等のドキュメント
     除外 : 動画 (YouTube/FB/Drive 等) ・画像 (.jpg/.png 等) ・
            Google自身のサイト ・ メールリンク (mailto:) など
     ======================================================== -->
<script>
(function(){
  "use strict";

  // ---- 対象言語の検出 ---------------------------------------------------
  function detectLang(){
    try {
      var sp = new URLSearchParams(location.search);
      var tl = sp.get('_x_tr_tl'); if(tl) return tl;
      var m = location.hash.match(/translateto=([a-zA-Z-]+)/);
      if(m) return decodeURIComponent(m[1]);
      var lang = sp.get('lang'); if(lang) return lang;
      var cookieMatch = document.cookie.match(/(?:^|;\s*)googtrans=\/[^/]+\/([^;]+)/);
      if(cookieMatch) return cookieMatch[1];
      var sLang = sessionStorage.getItem('selectedLang') || localStorage.getItem('selectedLang');
      if (sLang) return sLang;
    } catch(e) {}
    return '';
  }
  var TARGET_LANG = detectLang();
  if(!TARGET_LANG || TARGET_LANG === 'ja') return;

  // ---- 除外判定 (動画 / 画像 / Google自身) ------------------------------
  // ※ PDF・テキスト・docx・xlsx 等は ★翻訳プロキシ経由★ にする (ユーザー要望)
  var SKIP_HOSTS_RE   = /(?:^|\.)(?:youtube\.com|youtu\.be|facebook\.com|fb\.watch|vimeo\.com|tiktok\.com|drive\.google\.com|docs\.google\.com|nicovideo\.jp|instagram\.com|twitter\.com|x\.com)$/i;
  var GOOGLE_HOST_RE  = /^(?:www\.)?google\.[a-z.]+$/i;
  var IMG_EXT_RE      = /\.(?:jpe?g|png|gif|webp|svg|bmp|ico|avif|heic|heif)(?:[?#]|$)/i;
  var TRANSLATE_GOOG  = '.translate.goog';

  // ---- URL を翻訳プロキシ URL へ変換 -----------------------------------
  function toProxyUrl(href){
    if(!href || typeof href !== 'string') return href;
    if(/^(?:mailto:|tel:|javascript:|#)/i.test(href)) return href;
    if(!/^https?:\/\//i.test(href)) return href;

    var u;
    try{ u = new URL(href, location.href); }catch(e){ return href; }
    var host = u.hostname.toLowerCase();

    // (A) 既に *.translate.goog → _x_tr_tl だけ書き換える
    if(host.length > TRANSLATE_GOOG.length &&
       host.slice(-TRANSLATE_GOOG.length) === TRANSLATE_GOOG){
      if(!u.searchParams.get('_x_tr_sl'))  u.searchParams.set('_x_tr_sl','ja');
      u.searchParams.set('_x_tr_tl', TARGET_LANG);
      if(!u.searchParams.get('_x_tr_hl'))  u.searchParams.set('_x_tr_hl','ja');
      if(!u.searchParams.get('_x_tr_pto')) u.searchParams.set('_x_tr_pto','wapp');
      return u.toString();
    }

    // (B) translate.google.com 自体はそのまま (既に翻訳ラッパー)
    if(host === 'translate.google.com' || host === 'translate.googleusercontent.com') return href;

    // (Special) Daijob specific rules
    if(host === 'www.daijob.com' || host === 'daijob.com'){
      // 日本語を選択時に、 https://www.daijob.com/ はそのままGoogle翻訳しないで表示
      if(TARGET_LANG === 'ja') return href;
      // /en/ ページは常に Google翻訳を通さず、そのまま表示する
      if(u.pathname.indexOf('/en/') === 0) return href;
    }

    // (C) 動画 / SNS / Drive 等 → 再生可能に保つためそのまま
    if(SKIP_HOSTS_RE.test(host)) return href;

    // (D) Google 自身のサイト (検索 / マップ等) → そのまま
    if(GOOGLE_HOST_RE.test(host)) return href;

    // (E) 直接画像 URL → 表示のためそのまま
    if(IMG_EXT_RE.test(u.pathname)) return href;

    // (F) その他 (HTML / PDF / TXT / DOCX / XLSX 等) → 翻訳プロキシ経由
    //     例: aon.tokyo → aon-tokyo.translate.goog
    //     例: aon.tokyo/r.pdf → aon-tokyo.translate.goog/r.pdf?...
    //     ※ ホスト名に元から `-` がある場合は `--` にエスケープ
    var proxyHost = host.replace(/-/g,'--').replace(/\./g,'-') + TRANSLATE_GOOG;
    u.hostname = proxyHost;
    u.searchParams.set('_x_tr_sl','ja');
    u.searchParams.set('_x_tr_tl', TARGET_LANG);
    u.searchParams.set('_x_tr_hl','ja');
    u.searchParams.set('_x_tr_pto','wapp');
    
  // 内部ドメインの場合はハッシュも付与
  var SELF_DOMAIN_RE = /(^|\.)(ala\.tokyo|aon\.co\.jp|aon\.tokyo|audiocafe\.tokyo|icpo\.tokyo|ion\.tokyo|nanosoft\.jp|nasa\.tokyo|raysoft\.jp)$/i;
  if(SELF_DOMAIN_RE.test(host)){
    var hash = u.hash || '';
    if(hash.indexOf('translateto=') === -1){
      var parts = hash.replace(/^#/,'').split('&').filter(function(s){ return s; });
      parts.push('translateto=' + encodeURIComponent(TARGET_LANG));
      u.hash = '#' + parts.join('&');
    }
    if(!u.searchParams.has('lang')) u.searchParams.set('lang', TARGET_LANG);
  }
    
    return u.toString();
  }

  // ---- DOM 中のすべての <a href> を書き換え ----------------------------
  function rewriteAll(){
    var as = document.querySelectorAll('a[href]');
    for(var i=0; i<as.length; i++){
      var a = as[i];
      if(a.dataset && a.dataset.translateProxied === '1') continue;
      // notranslate コンテナ内のリンクは触らない (動画LIST 等)
      if(a.closest && a.closest('.notranslate, [translate="no"]')) continue;

      // data-daijob-en: 表示言語が英語の場合は英語版URLに差し替えてプロキシもスキップ
      // ※ data-no-translate より先に判定する（両属性が共存する場合のため）
      var enAlt = a.getAttribute('data-daijob-en');
      if(enAlt && (TARGET_LANG === 'en' || TARGET_LANG.indexOf('en-') === 0)){
        a.setAttribute('href', enAlt);
        a.setAttribute('data-no-translate', '1');
        if(a.dataset) a.dataset.translateProxied = '1';
        if(!a.hasAttribute('target')){
          a.setAttribute('target','_blank');
          a.setAttribute('rel','noopener noreferrer');
        }
        continue;
      }

      // data-no-translate="1": 翻訳プロキシを経由させない（常に素のURLのまま）
      if(a.getAttribute('data-no-translate') === '1'){
        if(a.dataset) a.dataset.translateProxied = '1';
        continue;
      }

      var orig = a.getAttribute('href');
      if(!orig) continue;
      var fixed = toProxyUrl(orig);
      if(fixed && fixed !== orig){
        a.setAttribute('href', fixed);
        if(a.dataset) a.dataset.translateProxied = '1';
        // 別タブで開く (元ページに戻れるように)
        if(!a.hasAttribute('target')){
          a.setAttribute('target','_blank');
          a.setAttribute('rel','noopener noreferrer');
        }
      }
    }
  }

  // 初回実行
  if(document.readyState === 'loading'){
    document.addEventListener('DOMContentLoaded', rewriteAll);
  } else {
    rewriteAll();
  }

  // 動的に挿入されるリンクにも対応 (debounce)
  if(window.MutationObserver){
    var pending = false;
    var mo = new MutationObserver(function(){
      if(pending) return;
      pending = true;
      setTimeout(function(){ pending = false; rewriteAll(); }, 120);
    });
    var startObserve = function(){
      if(document.body) mo.observe(document.body, { childList:true, subtree:true });
    };
    if(document.body) startObserve();
    else document.addEventListener('DOMContentLoaded', startObserve);
  }

  // 手動再適用用 (デバッグ用)
  window.__rewriteLinksToProxy = rewriteAll;

  // ---- クリック時バイパス -----------------------------------------------
  // 別 IIFE の rewriteAll が href を *.translate.goog に書き換えていても、
  // ここで強制的に素のURLに戻して window.open する。
  // stopImmediatePropagation() で他のクリックハンドラも止める。
  function stripTranslateProxy(href){
    if(!href) return href;
    try{
      var u = new URL(href, location.href);
      var host = (u.hostname || '').toLowerCase();

      // translate.google.com のラッパーURL（.../website?u= または .../translate?u=）を素のURLへ戻す
      if(host === 'translate.google.com' && (u.pathname === '/website' || u.pathname === '/translate')){
        var wrapped = u.searchParams.get('u');
        if(!wrapped) return href;
        var prev = wrapped;
        for(var di=0; di<3; di++){
          try{
            var dec = decodeURIComponent(prev);
            if(dec === prev) break;
            prev = dec;
          }catch(e){ break; }
        }
        return prev;
      }

      // translate.goog proxy
      if(host.indexOf('.translate.goog') === -1) return href;
      var sub = u.hostname.replace(/\.translate\.goog$/, '');
      // "--" は元の "-"、それ以外の "-" は元の "." に戻す
      var orig = sub.replace(/--/g, '\u0001').replace(/-/g, '.').replace(/\u0001/g, '-');
      var sp = u.searchParams;
      ['_x_tr_sl','_x_tr_tl','_x_tr_hl','_x_tr_pto','_x_tr_hist'].forEach(function(k){ sp.delete(k); });
      var qs = sp.toString();
      return 'https://' + orig + u.pathname + (qs ? '?' + qs : '') + (u.hash || '');
    }catch(e){ return href; }
  }

  document.addEventListener('click', function(ev){
    var a = ev.target.closest && ev.target.closest('a[href]');
    if(!a) return;

    var hasNoTranslate = a.getAttribute('data-no-translate') === '1';
    var enAlt          = a.getAttribute('data-daijob-en');
    if(!hasNoTranslate && !enAlt) return;

    var isEn = TARGET_LANG === 'en' || TARGET_LANG.indexOf('en-') === 0;

    // 開くべきURLを決定:
    //  - data-daijob-en + 英語表示 → 強制的に /en/ URL
    //  - それ以外 → href を素のURL化（translate.goog 経由なら剥がす）
    var target;
    if(enAlt && isEn){
      target = enAlt;
    } else {
      target = stripTranslateProxy(a.getAttribute('href') || '');
    }
    if(!target) return;

    ev.preventDefault();
    ev.stopPropagation();
    if(ev.stopImmediatePropagation) ev.stopImmediatePropagation();
    window.open(target, '_blank', 'noopener,noreferrer');
  }, true);
})();
</script>

</body>
</html>
<?php
// ============================================================
// ★ 動画ランチャーモード (?mode=videolauncher)
// ============================================================
if ($is_videolauncher):
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>動画ランチャー — AUDIOCAFE</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{background:#0a0f1e;color:#e2e8f0;font-family:'Segoe UI',system-ui,sans-serif;min-height:100vh}
a{color:#22d3ee;text-decoration:none}
a:hover{text-decoration:underline}
#app{max-width:860px;margin:0 auto;padding:1.25rem 1rem 3rem}
.hd{display:flex;align-items:center;gap:.75rem;margin-bottom:1.5rem;flex-wrap:wrap}
.hd h1{font-size:1.25rem;font-weight:800;color:#f8fafc}
.back-link{display:inline-block;font-size:.78rem;color:#94a3b8;border:1px solid rgba(148,163,184,.25);padding:.35rem .85rem;border-radius:8px}
.back-link:hover{color:#22d3ee;border-color:rgba(34,211,238,.4);text-decoration:none}
.search-row{display:flex;gap:.5rem;margin-bottom:.75rem}
.search-row input{flex:1;padding:.65rem .9rem;border-radius:10px;border:1px solid rgba(34,211,238,.3);background:rgba(15,23,42,.85);color:#f1f5f9;font-size:.875rem;outline:none}
.search-row input:focus{border-color:rgba(34,211,238,.7);box-shadow:0 0 0 3px rgba(34,211,238,.12)}
.search-row button{padding:.65rem 1.1rem;border-radius:10px;border:1px solid rgba(34,211,238,.45);background:rgba(34,211,238,.18);color:#e0f2fe;font-size:.875rem;font-weight:700;cursor:pointer;white-space:nowrap}
.search-row button:hover{background:rgba(34,211,238,.32);border-color:rgba(34,211,238,.75)}
.hint{background:rgba(15,23,42,.7);border:1px solid rgba(148,163,184,.18);border-radius:8px;padding:.65rem 1rem;font-size:.78rem;color:#94a3b8;margin-bottom:1rem;line-height:1.6}
.hint strong{color:#cbd5e1}
.status{padding:.65rem 1rem;border-radius:8px;border:1px solid rgba(148,163,184,.22);background:rgba(15,23,42,.8);font-size:.82rem;color:#94a3b8;margin-bottom:1rem;display:none}
.ctrl-bar{background:rgba(15,23,42,.88);border:1px solid rgba(34,211,238,.22);border-radius:10px;padding:.65rem 1rem;margin-bottom:1rem;display:none;align-items:center;gap:.65rem;flex-wrap:wrap}
.ctrl-bar .now-title{font-size:.82rem;font-weight:700;color:#f1f5f9;flex:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;min-width:0}
.ctrl-bar .idx{font-size:.72rem;color:#64748b;white-space:nowrap}
.mini-btn{font-size:.72rem;font-weight:700;padding:.35rem .75rem;border-radius:8px;border:1px solid rgba(34,211,238,.38);background:rgba(15,23,42,.6);color:#e0f2fe;cursor:pointer}
.mini-btn:hover{border-color:rgba(34,211,238,.75);background:rgba(34,211,238,.18)}
.auto-chk{display:flex;align-items:center;gap:.35rem;font-size:.75rem;color:#94a3b8;cursor:pointer}
.auto-chk input{width:14px;height:14px;accent-color:#22d3ee;cursor:pointer}
.vcard{background:rgba(15,23,42,.72);border:1px solid rgba(255,255,255,.07);border-radius:12px;overflow:hidden;margin-bottom:.7rem;transition:border-color .15s}
.vcard:hover{border-color:rgba(34,211,238,.28)}
.vcard-row{display:flex;align-items:stretch}
.vthumb{width:108px;min-height:68px;background:#111;flex-shrink:0;position:relative;overflow:hidden;display:flex;align-items:center;justify-content:center}
.vthumb img{width:100%;height:100%;object-fit:cover;display:block}
.vthumb-ico{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:1.8rem;color:rgba(255,255,255,.35)}
.vbody{flex:1;padding:.75rem .9rem;min-width:0;display:flex;flex-direction:column;gap:.3rem}
.vbody-top{display:flex;align-items:center;gap:.45rem;flex-wrap:wrap}
.badge{font-size:.68rem;padding:2px 8px;border-radius:8px;font-weight:700;white-space:nowrap}
.b-yt{background:#7f1d1d;color:#fca5a5}
.b-tw{background:#1e3a5f;color:#93c5fd}
.b-fb{background:#312e81;color:#c4b5fd}
.b-ig{background:#831843;color:#f9a8d4}
.b-vm{background:#064e3b;color:#6ee7b7}
.b-nc{background:#78350f;color:#fcd34d}
.b-mp4{background:#1e293b;color:#cbd5e1}
.b-tk{background:#450a0a;color:#fca5a5}
.b-other{background:#1e293b;color:#94a3b8}
.can-tag{font-size:.68rem;color:#4ade80;white-space:nowrap}
.no-tag{font-size:.68rem;color:#fb923c;white-space:nowrap}
.vtitle{font-size:.82rem;font-weight:600;color:#f1f5f9;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.vurl{font-size:.65rem;color:#64748b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.vbtns{display:flex;gap:.45rem;flex-wrap:wrap;margin-top:.3rem}
.btn-play{font-size:.72rem;padding:.3rem .85rem;border-radius:7px;border:1px solid rgba(34,211,238,.4);background:rgba(34,211,238,.15);color:#e0f2fe;cursor:pointer;display:inline-flex;align-items:center;gap:.3rem}
.btn-play:hover{background:rgba(34,211,238,.28);border-color:rgba(34,211,238,.7)}
.btn-open{font-size:.72rem;padding:.3rem .85rem;border-radius:7px;border:1px solid rgba(148,163,184,.3);background:transparent;color:#94a3b8;cursor:pointer}
.btn-open:hover{border-color:rgba(34,211,238,.45);color:#22d3ee}
.embed-wrap{border-top:1px solid rgba(255,255,255,.06);display:none}
.embed-wrap iframe,.embed-wrap video{width:100%;display:block;border:none}
.empty{text-align:center;padding:3rem 1rem;color:#475569;font-size:.9rem;display:none}
</style>
</head>
<body>
<div id="app">
  <div class="hd">
    <a href="/" class="back-link">← AUDIOCAFE トップへ</a>
    <h1>🎬 動画リンク自動抽出ランチャー</h1>
  </div>

  <div class="search-row">
    <input id="urlIn" type="url" placeholder="ブログ / アメブロ / X / Facebook / note / 一般サイトの URL を入力" />
    <button onclick="doAnalyze()">🔍 解析</button>
  </div>

  <div class="hint">
    <strong>▶ 自動再生:</strong> YouTube・Vimeo・ニコニコ動画・MP4直リンク &nbsp;|&nbsp;
    <strong>↗ 遷移して再生:</strong> Facebook・X・Instagram・TikTok（ブラウザのログイン状態で再生）<br>
    URLを入力してEnterキーまたは「解析」ボタンで動画リンクを自動検出します。
  </div>

  <div id="statusBox" class="status"></div>

  <div id="ctrlBar" class="ctrl-bar">
    <span class="now-title" id="nowTitle">—</span>
    <span class="idx" id="nowIdx"></span>
    <button class="mini-btn" onclick="goPrev()">◀ 前へ</button>
    <button class="mini-btn" onclick="goNext()">次へ ▶</button>
    <label class="auto-chk"><input type="checkbox" id="autoNext" checked> 自動で次へ</label>
  </div>

  <div id="listArea"></div>
  <div id="emptyBox" class="empty">動画リンクが見つかりませんでした。別のURLをお試しください。</div>
</div>

<script>
(function(){
var PT={
  youtube:{name:'YouTube',badge:'b-yt',canEmbed:true,detect:function(u){var m=u.match(/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/);return m?{id:m[1],embed:'https://www.youtube.com/embed/'+m[1]+'?autoplay=1&rel=0',thumb:'https://img.youtube.com/vi/'+m[1]+'/mqdefault.jpg',open:u}:null;}},
  vimeo:{name:'Vimeo',badge:'b-vm',canEmbed:true,detect:function(u){var m=u.match(/vimeo\.com\/(?:video\/)?(\d+)/);return m?{id:m[1],embed:'https://player.vimeo.com/video/'+m[1]+'?autoplay=1',thumb:'https://vumbnail.com/'+m[1]+'.jpg',open:u}:null;}},
  nicovideo:{name:'ニコニコ',badge:'b-nc',canEmbed:true,detect:function(u){var m=u.match(/nicovideo\.jp\/watch\/((?:sm|nm|so|lv)\d+)/);return m?{id:m[1],embed:'https://embed.nicovideo.jp/watch/'+m[1]+'?autoplay=1',thumb:null,open:u}:null;}},
  mp4:{name:'MP4',badge:'b-mp4',canEmbed:true,detect:function(u){return /\.(mp4|webm|ogg|mov)(\?.*)?$/i.test(u)?{id:u,embed:u,thumb:null,open:u,isVideo:true}:null;}},
  twitter:{name:'X / Twitter',badge:'b-tw',canEmbed:false,detect:function(u){var m=u.match(/(?:twitter\.com|x\.com)\/\w+\/status\/(\d+)/);return m?{id:m[1],embed:null,thumb:null,open:u}:null;}},
  facebook:{name:'Facebook',badge:'b-fb',canEmbed:false,detect:function(u){return /facebook\.com\/(watch|video|reel)|fb\.watch/i.test(u)?{id:u,embed:null,thumb:null,open:u}:null;}},
  instagram:{name:'Instagram',badge:'b-ig',canEmbed:false,detect:function(u){var m=u.match(/instagram\.com\/(?:p|reel|tv)\/([A-Za-z0-9_-]+)/);return m?{id:m[1],embed:null,thumb:null,open:u}:null;}},
  tiktok:{name:'TikTok',badge:'b-tk',canEmbed:false,detect:function(u){return /tiktok\.com\/@[^/]+\/video\/\d+|vm\.tiktok\.com/.test(u)?{id:u,embed:null,thumb:null,open:u}:null;}}
};
function detectPlatform(url){for(var k in PT){var r=PT[k].detect(url);if(r)return Object.assign({},r,{platform:k,platformName:PT[k].name,badge:PT[k].badge,canEmbed:PT[k].canEmbed});}return null;}
var videos=[],curIdx=-1;
function setStatus(msg,show){var b=document.getElementById('statusBox');b.style.display=show?'block':'none';b.textContent=msg;}
function doAnalyze(){
  var url=document.getElementById('urlIn').value.trim();
  if(!url)return;
  document.getElementById('listArea').innerHTML='';
  document.getElementById('emptyBox').style.display='none';
  document.getElementById('ctrlBar').style.display='none';
  setStatus('AI がページを解析して動画リンクを抽出中...',true);
  document.querySelectorAll('.search-row button').forEach(function(b){b.disabled=true;});
  videos=[];curIdx=-1;
  var fetchHtml=function(){
    return fetch('https://api.allorigins.win/get?url='+encodeURIComponent(url))
      .then(function(r){return r.json();}).catch(function(){return{contents:''};});
  };
  fetchHtml().then(function(pd){
    var html=pd.contents||'';
    var title=url;
    var tm=html.match(/<title[^>]*>([^<]+)<\/title>/i);
    if(tm)title=tm[1].trim();
    var prompt='あなたはウェブページ内の動画リンクを検出する専門AIです。\nページURL: '+url+'\nページタイトル: '+title+'\nHTML（先頭12000文字）:\n'+html.slice(0,12000)+'\n\n【検出対象】以下の動画URLを全て抽出:\n- YouTube: youtube.com/watch?v=, youtu.be/, /embed/, /shorts/\n- X(Twitter): twitter.com/*/status/*, x.com/*/status/*\n- Facebook: facebook.com/watch, /video/, /reel/, fb.watch\n- Instagram: instagram.com/p/, /reel/, /tv/\n- TikTok: tiktok.com/@*/video/*\n- Vimeo: vimeo.com/数字\n- ニコニコ動画: nicovideo.jp/watch/sm*\n- MP4直リンク: .mp4, .webm\nHTMLに動画URLがない場合、ページURLがSNS投稿なら動画候補として含めてください。\n\n回答はJSONのみ:\n{"videos":[{"url":"完全URL","title":"タイトル（不明なら空文字）","platform":"youtube|twitter|facebook|instagram|tiktok|vimeo|nicovideo|mp4|other"}],"pageTitle":"'+title+'"}';
    return fetch('https://api.anthropic.com/v1/messages',{
      method:'POST',headers:{'Content-Type':'application/json'},
      body:JSON.stringify({model:'claude-sonnet-4-20250514',max_tokens:1500,messages:[{role:'user',content:prompt}]})
    }).then(function(r){return r.json();}).then(function(ad){
      var raw=(ad.content||[]).map(function(b){return b.text||'';}).join('');
      try{return JSON.parse(raw.replace(/```json|```/g,'').trim());}catch(e){return{videos:[]};}
    });
  }).then(function(parsed){
    var rawList=parsed.videos||[];
    videos=[];
    rawList.forEach(function(v){
      if(!v.url)return;
      var det=detectPlatform(v.url);
      if(det){videos.push(Object.assign({},det,{title:v.title||'',origUrl:v.url}));}
      else{videos.push({platform:'other',platformName:'外部リンク',badge:'b-other',canEmbed:false,id:v.url,embed:null,thumb:null,open:v.url,title:v.title||v.url,origUrl:v.url});}
    });
    setStatus('',false);
    document.querySelectorAll('.search-row button').forEach(function(b){b.disabled=false;});
    if(videos.length===0){document.getElementById('emptyBox').style.display='block';return;}
    renderAll();
    var cb=document.getElementById('ctrlBar');cb.style.display='flex';updateCtrl(0);
  }).catch(function(err){
    setStatus('エラー: '+err.message,true);
    document.querySelectorAll('.search-row button').forEach(function(b){b.disabled=false;});
  });
}
function renderAll(){
  var area=document.getElementById('listArea');area.innerHTML='';
  videos.forEach(function(v,i){
    var wrap=document.createElement('div');wrap.className='vcard';wrap.id='vc-'+i;
    var thumbHtml=v.thumb?'<img src="'+v.thumb+'" alt="" loading="lazy">':'<div class="vthumb-ico">▶</div>';
    var canTag=v.canEmbed?'<span class="can-tag">▶ 自動再生可</span>':'<span class="no-tag">↗ 遷移して再生</span>';
    var playBtn=v.canEmbed
      ?'<button class="btn-play" onclick="toggleEmbed('+i+')">▶ 再生</button>'
      :'<button class="btn-play" style="background:rgba(74,222,128,.12);border-color:rgba(74,222,128,.4);color:#4ade80;" onclick="openPage(\''+encodeURIComponent(v.open||v.origUrl)+'\')">↗ ページを開いて再生</button>';
    wrap.innerHTML='<div class="vcard-row"><div class="vthumb">'+thumbHtml+'</div><div class="vbody"><div class="vbody-top"><span class="badge '+v.badge+'">'+v.platformName+'</span>'+canTag+'</div><div class="vtitle">'+(v.title||v.id||'—')+'</div><div class="vurl">'+(v.open||v.origUrl||'').slice(0,80)+'</div><div class="vbtns">'+playBtn+'<button class="btn-open" onclick="openPage(\''+encodeURIComponent(v.open||v.origUrl)+'\')">↗ 元ページ</button></div></div></div><div class="embed-wrap" id="ew-'+i+'"></div>';
    area.appendChild(wrap);
  });
}
function toggleEmbed(i){
  var v=videos[i];var ew=document.getElementById('ew-'+i);
  if(ew.style.display==='block'){ew.style.display='none';ew.innerHTML='';return;}
  closeAllEmbeds();ew.style.display='block';
  if(v.isVideo||v.platform==='mp4'){
    ew.innerHTML='<video src="'+v.embed+'" controls autoplay style="width:100%;max-height:380px;background:#000" onended="onEnded('+i+')"></video>';
  }else{
    var h=(v.badge==='b-yt'||v.badge==='b-nc')?320:280;
    ew.innerHTML='<iframe src="'+v.embed+'" height="'+h+'" frameborder="0" allowfullscreen allow="autoplay;encrypted-media;picture-in-picture"></iframe>';
  }
  updateCtrl(i);curIdx=i;
  ew.scrollIntoView({behavior:'smooth',block:'nearest'});
}
function onEnded(i){if(document.getElementById('autoNext').checked)setTimeout(function(){goNext();},700);}
function closeAllEmbeds(){videos.forEach(function(_,i){var e=document.getElementById('ew-'+i);if(e){e.style.display='none';e.innerHTML='';}});}
function updateCtrl(i){if(i<0||i>=videos.length)return;document.getElementById('nowTitle').textContent=videos[i].title||videos[i].id||'—';document.getElementById('nowIdx').textContent=(i+1)+' / '+videos.length;curIdx=i;}
function goNext(){var n=curIdx+1;if(n>=videos.length){setStatus('全ての動画の確認が完了しました。',true);return;}closeAllEmbeds();if(videos[n].canEmbed){toggleEmbed(n);}else{updateCtrl(n);openPage(encodeURIComponent(videos[n].open||videos[n].origUrl));}}
function goPrev(){var p=curIdx-1;if(p<0)return;closeAllEmbeds();if(videos[p].canEmbed){toggleEmbed(p);}else{updateCtrl(p);}}
function openPage(enc){window.open(decodeURIComponent(enc),'_blank','noopener,noreferrer');}
document.getElementById('urlIn').addEventListener('keydown',function(e){if(e.key==='Enter')doAnalyze();});
})();
</script>
</body>
</html>
<?php endif; ?>