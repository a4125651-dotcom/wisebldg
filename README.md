# wisebldg

정적 홈페이지. GitHub Pages로 호스팅하고, 카페24에서 구매한 도메인 `wisebldg.kr`을 연결합니다.
`main` 브랜치에 push하면 1~2분 뒤 https://wisebldg.kr 에 반영됩니다.

## GitHub Pages 설정

**Settings → Pages**
- Source: Deploy from a branch → `main` / `(root)`
- Custom domain: `wisebldg.kr` (저장소의 `CNAME` 파일과 같은 값)
- DNS 확인 후 **Enforce HTTPS** 체크

## 카페24 DNS 설정 (wisebldg.kr)

| 호스트 | 타입 | 값 |
|---|---|---|
| `wisebldg.kr` (@) | A | `185.199.108.153` |
| `wisebldg.kr` (@) | A | `185.199.109.153` |
| `wisebldg.kr` (@) | A | `185.199.110.153` |
| `wisebldg.kr` (@) | A | `185.199.111.153` |
| `www` | CNAME | `a4125651-dotcom.github.io` |
