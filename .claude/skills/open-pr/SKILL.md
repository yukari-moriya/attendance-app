---
name: open-pr
description: Issue のブランチを GitHub のプルリクエストにし、マージのあとを片付ける。確認の結果を集めて決まった型の本文を書き、見せて承認をもらってから push して PR を作り、見るポイントを伝える。マージしたと言われたら、main を pull し、ローカルと GitHub のブランチを消して伝える。「PR を作って」「PR の本文を見せて」「マージしたよ」など、PR を出す話やマージのあとの話が出たときに使う。マージはしない。
---

# プルリクエストを出す・マージのあとを片付ける

Issue のブランチ（`feature/<Issue番号>-<内容>`）から `main` への PR を出す。

## PR を出す

### 1. 状態を確かめる

- 今のブランチが `feature/` で始まることを確かめる。`main` なら止まる。
- `git status` がきれいなことを確かめる。コミットしていない変更があれば、見せて止まる。
- `git log --oneline main..HEAD` でコミットを並べる。
- `git fetch origin` のあと、main に push していないコミット（設計書の変更など）がないかを `git rev-list --count origin/main..main` で見る。あれば、先に main を push しないと PR に混ざるので、main の push も承認の対象に入れる。
- Issue 番号はブランチ名から読む。`gh issue view <番号>` で「やること」と「完了条件」を確かめる。

### 2. 材料を集める

- `sail bin pint --test` と、Issue の「完了条件」のコマンドを実行する。テストがあれば `sail artisan test` も実行する。終了コードは `tail` などに通さずに取る（通すなら `set -o pipefail`）。
- 失敗したものは直さずに、そのまま報告して止まる。直すかどうかはユーザーが決める。
- 確かめていないこと、自分で決めたこと、あとの Issue で直るもの、設計書や Issue を変えたことを、コミットの内容から洗い出す。

### 3. 名前と本文を書く

- 名前は、Issue の名前にする。
- 本文は development.md の「PR」のとおり、次の形にする。

```markdown
## 概要
<この PR が何のためか。1〜2文>

## やったこと
- <やることの項目ごとに、何をしたか。自分で決めたことや、あとの Issue で直すものもここに書く>

## 確かめたこと
- <実行したコマンドと結果。確かめた挙動>
- <確かめていないことと、その理由>

Closes #<Issue番号>

🤖 Generated with [Claude Code](https://claude.com/claude-code)
```

### 4. 見せて、承認をもらう

名前と本文をそのまま見せて止まる。あわせて、次も承認の対象として書く。

- ブランチの push（と、要るときは main の push）
- PR を作るときに、Issue の「やること」と完了条件をチェック済みにすること

「PR を作って」と最初に言われていても、ここで止まる。本文の直しを頼まれたら、直して見せ直す。

### 5. push して PR を作る

承認をもらったら、次を行う。

1. 要るときは `git push origin main`。
2. `git push -u origin <ブランチ名>`
3. `gh pr create --base main --head <ブランチ名> --title "<名前>" --body-file <本文のファイル>`
4. Issue の本文の `- [ ]` を `- [x]` にする（`gh issue edit <番号> --body-file`）。
5. `gh pr view` で、本文が見せたとおりか、`Closes` で Issue につながっているかを確かめる。

### 6. 報告して、見るポイントを伝える

PR の URL を伝え、ユーザーが自分で見るときのポイントを書く。

- 差分の大きいコミット・ファイルと、それが機械的な変更か（Pint の整形、`composer.lock`、削除など）。同じ PR の中で作って消したファイルは「Files changed」に出ないことも書く。
- ブラウザでの見方: コンテナが動いているか、どの URL で何が出るか、まだ動かないもの（あとの Issue で作るもの）、開発用の DB の状態、止め方（`sail down`）。
- わざと変えていないもの（`.env`、あとの Issue で直すもの、など）。

マージはユーザーが GitHub で行う。

## マージのあとを片付ける

「マージしたよ」と言われたら、次を行う。

1. `gh pr view <番号>` でマージされたことを、`gh issue view <番号>` で Issue が閉じたことを確かめる。
2. `git status` がきれいなことを確かめてから、`git switch main` → `git pull --ff-only origin main`。
3. ローカルのブランチを消す（`git branch -d <ブランチ名>`）。
4. GitHub のブランチを消す（`git push origin --delete <ブランチ名>`）。GitHub の自動削除は使わない。
5. 消したブランチの名前を、ローカル・GitHub のそれぞれについて伝える。

## やらないこと

- マージしない（`gh pr merge` を使わない）。
- 本文を見せて承認をもらう前に、push や PR の作成をしない。
- 失敗した確認を、成功したように書かない。
