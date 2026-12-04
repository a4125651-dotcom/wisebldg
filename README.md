# wisebldg

정적 홈페이지. `main` 브랜치에 push하면 GitHub Actions가 카페24 웹호스팅 `/www/`로 FTP 자동 배포합니다.

## 배포 설정

GitHub 저장소 **Settings → Secrets and variables → Actions**에 아래 3개를 등록합니다.

| Name | 값 |
|---|---|
| `FTP_SERVER` | 카페24 FTP 주소 (예: `아이디.cafe24.com`) |
| `FTP_USERNAME` | FTP 아이디 |
| `FTP_PASSWORD` | FTP 비밀번호 |

등록 후 **Actions → Deploy to Cafe24 → Run workflow**로 수동 실행하거나, 파일을 수정해 push하면 배포됩니다.
