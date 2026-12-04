# wisebldg — 지혜로운빌딩 이지혜 공인중개사 홈페이지

PHP(프레임워크 없음) + MySQL 원페이지 사이트와 관리자 페이지.
`main` 브랜치에 push 하면 GitHub Actions 가 PHP 문법 검사 후 카페24 웹호스팅으로 FTP 자동 배포합니다.

- 사이트: https://wisebldg.kr
- 관리자: https://wisebldg.kr/admin/
- 설치·배포·운영 안내: [docs/운영안내.md](docs/운영안내.md)
- DB 생성 SQL(초기 데이터 포함): [app/schema.sql](app/schema.sql)

## 로컬에서 보기

```powershell
php -S 127.0.0.1:8088 -t www
```

DB 설정 없이도 화면은 기본값으로 나옵니다(상담 신청 저장과 관리자는 DB 필요).
로컬 DB를 쓰려면 `app/config.local.php` 를 만들어 `db_name`, `db_user`, `db_pass` 등을 넣습니다(저장소에 올리지 않음).
