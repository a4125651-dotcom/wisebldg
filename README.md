# wisebldg

정적 홈페이지. 코드는 GitHub에서 관리하고, `main` 브랜치에 push하면 GitHub Actions가 카페24 웹호스팅 `/www/`로 FTP 자동 배포합니다. 도메인 `wisebldg.kr`은 카페24 호스팅에 연결된 상태를 유지합니다.

## 배포 설정

GitHub 저장소 **Settings → Secrets and variables → Actions**에 아래 3개를 등록합니다.

| Name | 값 |
|---|---|
| `FTP_SERVER` | 카페24 FTP 주소 (호스팅관리 → FTP 정보) |
| `FTP_USERNAME` | FTP 아이디 |
| `FTP_PASSWORD` | FTP 비밀번호 |

등록 후 **Actions → Deploy to Cafe24 → Run workflow**로 수동 실행하거나, 파일을 수정해 push하면 배포됩니다.

## 문제 해결

- `550 Operation not permitted`: 카페24 호스팅관리 → 보안관리 → **FTP/Shell 접속설정**에서 해외 IP 접속을 허용합니다 (GitHub Actions 서버는 해외에 있음).
